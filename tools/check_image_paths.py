import os, re, sys

repo_root = r"d:\\xampp\\htdocs\\irme.in"
search_exts = {'.php', '.html', '.htm', '.css', '.js'}

src_regex = re.compile(r'''(?:src|href)\s*=\s*["']([^"']+)["']''', re.I)
url_regex = re.compile(r'''url\(\s*['\"]?([^\)'"]+)['\"]?\s*\)''', re.I)

ignore_prefixes = ('data:', 'http:', 'https:', '//')

missing = []
found = []

for root, dirs, files in os.walk(repo_root):
    for fname in files:
        _, ext = os.path.splitext(fname)
        if ext.lower() not in search_exts:
            continue
        fpath = os.path.join(root, fname)
        try:
            with open(fpath, 'r', encoding='utf-8', errors='ignore') as f:
                txt = f.read()
        except Exception as e:
            print(f"Could not read {fpath}: {e}")
            continue

        refs = []
        refs += src_regex.findall(txt)
        refs += url_regex.findall(txt)

        for ref in refs:
            ref = ref.strip()
            if not ref or ref.startswith(ignore_prefixes):
                continue
            # normalize query/hash
            ref_clean = ref.split('?',1)[0].split('#',1)[0]
            # candidate 1: relative to file
            cand1 = os.path.normpath(os.path.join(root, ref_clean))
            # candidate 2: relative to repo root (strip leading slash)
            cand2 = os.path.normpath(os.path.join(repo_root, ref_clean.lstrip('/\\')))
            exists1 = os.path.exists(cand1)
            exists2 = os.path.exists(cand2)
            if exists1:
                found.append((fpath, ref, cand1, 'relative'))
            elif exists2:
                found.append((fpath, ref, cand2, 'root'))
            else:
                missing.append((fpath, ref, cand1, cand2))

# Summarize
print('Scan root:', repo_root)
print('Total referenced images/assets found:', len(found)+len(missing))
print('Resolved on disk:', len(found))
print('Missing on disk:', len(missing))

if missing:
    print('\nTop missing references (file -> referenced path):')
    for fpath, ref, cand1, cand2 in missing[:200]:
        print(f"- {os.path.relpath(fpath, repo_root)}  ->  {ref}  (checked: {os.path.relpath(cand1, repo_root)} , {os.path.relpath(cand2, repo_root)})")

# Also print a few examples of found
if found:
    print('\nExamples resolved references:')
    for fpath, ref, cand, how in found[:50]:
        print(f"- {os.path.relpath(fpath, repo_root)}  ->  {ref}  => {how} => {os.path.relpath(cand, repo_root)}")

# Exit with non-zero if many missing
if len(missing) > 0:
    sys.exit(2)
else:
    sys.exit(0)
