# Homepage Claims Audit - 2026-06-15

Scope: local homepage at `http://localhost/irme.in/` and shared public includes rendered by that page. No production or cPanel access was used.

## Decisions

| Area | Previous wording/presentation | Decision | Replacement |
| --- | --- | --- | --- |
| About highlight | Affiliated with W.H.O., I.R.M.A., U.G.C., and N.S.D.C. Delhi | Removed. Local evidence was not found during this pass. | Practical community-health education with flexible online and in-center learning options. |
| Course note | Supreme Court practice/employment claim | Removed. No judgment/case/date evidence was present locally. | Applicant disclaimer about law, qualification, employer requirements and state regulations. |
| Popular CMS ED copy | WHO-aligned essential drugs and community medical service | Removed. | Primary health care and community medical service training. |
| Header | WHO logo displayed beside IRME/Tarbiyat | Removed. It implied an affiliation or endorsement not evidenced locally. | Header now shows IRME and Tarbiyat only. |
| Approvals section | WHO card, WHO compliance stat, worldwide/global recognition copy | Removed/reworded. | Academic references, registration guidance, applicant verification and course-scope awareness. |
| Telemedicine section | 1000+ patients, 50+ centers, 24/7 support, 95% success, AI diagnostics, HD video calls, cloud storage | Removed. Local evidence was not found. | Digital learning tools, portal orientation, learner support, practice sessions and neutral workflow language. |
| CMS ED book CTAs | W.H.O.-inspired/recommended book language | Removed. | Course-oriented primary health care study support. |
| Footer | World Health Organization important link | Removed from homepage footer. | IRME Telemedicine Portal link. |

## Verification

- Source scan: no matches for `WHO`, `W.H.O`, `World Health`, `Supreme Court`, `WHO-aligned`, old telemedicine metrics or old placeholder admission hub title in `index.php`, `include/`, and `css/`.
- Rendered homepage case-sensitive scan: `HasWHO=False`, `HasOldClaims=False`, `HasPortal=True`.
- Remaining production note: any future claim about recognition, affiliation, statutory permission or employment outcome should be backed by a named document, authority, date and link before reintroducing it.
