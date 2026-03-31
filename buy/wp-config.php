<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://wordpress.org/documentation/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'irmein_buy' );

/** Database username */
define( 'DB_USER', 'irmein_buy' );

/** Database password */
define( 'DB_PASSWORD', '@ap6SG1-R7' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         '4kjapvislzpy9octdgnkjpbbtf7xrlidtayekkgfrahkfudhfzihpzqdfdayqacq' );
define( 'SECURE_AUTH_KEY',  'xpkmf2elcw8l1jd9sjkhiakwllhnnpqwubstuorpgc4cwhepjppbcg53fgsgze1r' );
define( 'LOGGED_IN_KEY',    'ompikwcqsvo1ulrx3km0pik4xzw29glhn5ql4tbaw2tfgcf57k9njiztbdrm8zkf' );
define( 'NONCE_KEY',        'l6950obeetesdwjxl3pggwsscwub0bvltqx2s1h1rq3saelbmv8yksyowxc6r3yi' );
define( 'AUTH_SALT',        '5f89wt2wrxyej07c4nqhmuhcw5vcdajca1t01oayja7rqzf2co32gsiadk6go1uu' );
define( 'SECURE_AUTH_SALT', 'iz28q2ono3k7szgo1zjm2sh4atexs3ygayugyuktjoxk9veybxtcwaoqpoxvso6k' );
define( 'LOGGED_IN_SALT',   'qajomw0zhzyr6mzdazgvqwsmnrb0zzunwalw9rb2jyrzclgdnuko8vthgtrkyp6o' );
define( 'NONCE_SALT',       'ykhlfvbw6jtiqehz2c3gqofs0fpu9ul4kjjbon4zoy7agno5qp1lvjnzds3lgdju' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'buy_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/documentation/article/debugging-in-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
