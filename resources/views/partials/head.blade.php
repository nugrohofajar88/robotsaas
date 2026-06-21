<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? 'RobotSaaS' }}</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          "surface": "#f9f9ff", "surface-dim": "#d3daea", "surface-bright": "#f9f9ff",
          "surface-container-lowest": "#ffffff", "surface-container-low": "#f0f3ff",
          "surface-container": "#e7eefe", "surface-container-high": "#e2e8f8",
          "surface-container-highest": "#dce2f3", "surface-variant": "#dce2f3",
          "on-surface": "#151c27", "on-surface-variant": "#3c4a42",
          "inverse-surface": "#2a313d", "inverse-on-surface": "#ebf1ff",
          "outline": "#6c7a71", "outline-variant": "#bbcabf",
          "primary": "#006c49", "on-primary": "#ffffff",
          "primary-container": "#10b981", "on-primary-container": "#00422b",
          "inverse-primary": "#4edea3",
          "secondary": "#0058be", "on-secondary": "#ffffff",
          "secondary-container": "#2170e4", "on-secondary-container": "#fefcff",
          "tertiary": "#855300", "on-tertiary": "#ffffff",
          "tertiary-container": "#e29100", "on-tertiary-container": "#523200",
          "error": "#ba1a1a", "on-error": "#ffffff",
          "error-container": "#ffdad6", "on-error-container": "#93000a",
          "background": "#f9f9ff", "on-background": "#151c27"
        },
        borderRadius: { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
        spacing: {
          "base": "4px", "xs": "4px", "sm": "8px", "md": "16px", "lg": "24px",
          "xl": "32px", "2xl": "48px", "3xl": "64px",
          "sidebar-width": "260px", "container-max": "1280px", "gutter": "24px"
        }
      }
    }
  }
</script>
<style>
  body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f9f9ff; }
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
  .card-shadow { box-shadow: 0px 4px 6px -1px rgba(0,0,0,0.05), 0px 2px 4px -1px rgba(0,0,0,0.03); }
</style>
