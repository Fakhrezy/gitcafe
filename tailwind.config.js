import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";

// Palet gitcafe (docs/images/product.md §8). `gray` dan `blue`/`indigo` dipetakan
// ulang ke dark roast + caramel supaya semua view lama ikut bertema tanpa diedit satu per satu.
// caramel 500/600 sedikit lebih gelap dari accent-dark agar teks putih di tombol lolos WCAG AA (>= 4.5).
const roast = {
	50: "#FBF6EE",
	100: "#F4EADB",
	200: "#E6D7C3",
	300: "#C9B8A3",
	400: "#A8957F",
	500: "#85725E",
	600: "#5E4E40",
	700: "#3D2F25",
	800: "#2A1F18",
	900: "#1C1410",
	950: "#120C09",
};
const caramel = {
	50: "#FDF5EA",
	100: "#FAE6CC",
	200: "#F4CF9E",
	300: "#EEBB7C",
	400: "#E8A85C",
	500: "#AC5F1C",
	600: "#9C5517",
	700: "#834713",
	800: "#663810",
	900: "#4A290C",
	950: "#331B08",
};
const token = (name) => `rgb(var(--gc-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
	content: [
		"./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
		"./storage/framework/views/*.php",
		"./resources/views/**/*.blade.php",
	],

	darkMode: "class",

	theme: {
		extend: {
			fontFamily: {
				sans: ['"Space Grotesk"', ...defaultTheme.fontFamily.sans],
				mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
			},
			colors: {
				gray: roast,
				blue: caramel,
				indigo: caramel,
				gc: {
					bg: token("bg"),
					surface: token("surface"),
					text: token("text"),
					muted: token("muted"),
					accent: token("accent"),
					code: token("code"),
					"accent-dark": "#B4651E",
				},
			},
			borderRadius: {
				card: "1.5rem",
			},
			letterSpacing: {
				wordmark: "-0.035em",
			},
		},
	},

	plugins: [forms],
};
