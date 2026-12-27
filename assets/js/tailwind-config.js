/* Token desain CampRent Narrative (gabungan dari semua layar Stitch). Satu sumber untuk semua halaman. */
tailwind.config = {
  "darkMode": "class",
  "theme": {
    "extend": {
      "colors": {
        "inverse-surface": "#32302a",
        "on-surface": "#1d1c16",
        "surface-tint": "#3c6847",
        "surface-variant": "#e7e2d8",
        "surface-container-lowest": "#ffffff",
        "surface-bright": "#fef9ef",
        "primary-container": "#3f6b4a",
        "primary": "#275334",
        "on-secondary-fixed": "#022111",
        "tertiary": "#624500",
        "on-primary-fixed": "#00210c",
        "tertiary-container": "#805b00",
        "outline": "#727971",
        "on-tertiary-container": "#ffd896",
        "inverse-on-surface": "#f5f0e6",
        "primary-fixed": "#bdeec5",
        "surface-container-low": "#f8f3e9",
        "on-background": "#1d1c16",
        "inverse-primary": "#a2d2aa",
        "primary-fixed-dim": "#a2d2aa",
        "on-primary-fixed-variant": "#244f31",
        "tertiary-fixed": "#ffdea8",
        "on-primary": "#ffffff",
        "secondary-container": "#c8ebd1",
        "tertiary-fixed-dim": "#fabc3e",
        "on-tertiary-fixed": "#271900",
        "on-secondary-container": "#4c6b57",
        "surface-container": "#f2ede3",
        "background": "#fef9ef",
        "surface-container-high": "#ede8de",
        "secondary": "#466551",
        "on-tertiary-fixed-variant": "#5e4200",
        "on-primary-container": "#b8eac0",
        "error-container": "#ffdad6",
        "secondary-fixed-dim": "#accfb6",
        "on-surface-variant": "#414941",
        "secondary-fixed": "#c8ebd1",
        "surface-container-highest": "#e7e2d8",
        "on-secondary-fixed-variant": "#2f4d3a",
        "outline-variant": "#c1c9bf",
        "on-error-container": "#93000a",
        "surface": "#fef9ef",
        "on-secondary": "#ffffff",
        "surface-dim": "#dedad0",
        "on-error": "#ffffff",
        "error": "#ba1a1a",
        "on-tertiary": "#ffffff"
      },
      "borderRadius": {
        "DEFAULT": "0.25rem",
        "lg": "0.5rem",
        "xl": "0.75rem",
        "full": "9999px"
      },
      "spacing": {
        "space-xs": "0.25rem",
        "margin-desktop": "3rem",
        "margin": "1rem",
        "space-lg": "1.5rem",
        "space-xl": "2.5rem",
        "gutter": "1rem",
        "space-sm": "0.5rem",
        "margin-tablet": "2rem",
        "space-md": "1rem",
        "gutter-desktop": "1.5rem"
      },
      "fontFamily": {
        "label-md": [
          "Plus Jakarta Sans"
        ],
        "body-md": [
          "Plus Jakarta Sans"
        ],
        "headline-sm": [
          "Newsreader"
        ],
        "headline-lg": [
          "Newsreader"
        ],
        "headline-md": [
          "Newsreader"
        ],
        "label-lg": [
          "Plus Jakarta Sans"
        ],
        "body-sm": [
          "Plus Jakarta Sans"
        ],
        "display": [
          "Newsreader"
        ],
        "headline-lg-mobile": [
          "Newsreader"
        ],
        "display-mobile": [
          "Newsreader"
        ],
        "label-sm": [
          "Plus Jakarta Sans"
        ],
        "body-lg": [
          "Plus Jakarta Sans"
        ]
      },
      "fontSize": {
        "label-md": [
          "0.75rem",
          {
            "lineHeight": "1rem",
            "letterSpacing": "0.02em",
            "fontWeight": "600"
          }
        ],
        "body-md": [
          "1rem",
          {
            "lineHeight": "1.5rem",
            "fontWeight": "400"
          }
        ],
        "headline-sm": [
          "1.25rem",
          {
            "lineHeight": "1.75rem",
            "fontWeight": "600"
          }
        ],
        "headline-lg": [
          "2.25rem",
          {
            "lineHeight": "2.75rem",
            "fontWeight": "600"
          }
        ],
        "headline-md": [
          "1.5rem",
          {
            "lineHeight": "2rem",
            "fontWeight": "600"
          }
        ],
        "label-lg": [
          "0.875rem",
          {
            "lineHeight": "1.25rem",
            "letterSpacing": "0.01em",
            "fontWeight": "600"
          }
        ],
        "body-sm": [
          "0.875rem",
          {
            "lineHeight": "1.25rem",
            "fontWeight": "400"
          }
        ],
        "display": [
          "3.5rem",
          {
            "lineHeight": "4rem",
            "letterSpacing": "-0.02em",
            "fontWeight": "600"
          }
        ],
        "headline-lg-mobile": [
          "1.75rem",
          {
            "lineHeight": "2.25rem",
            "fontWeight": "600"
          }
        ],
        "display-mobile": [
          "2.25rem",
          {
            "lineHeight": "2.75rem",
            "letterSpacing": "-0.01em",
            "fontWeight": "600"
          }
        ],
        "label-sm": [
          "0.6875rem",
          {
            "lineHeight": "0.875rem",
            "letterSpacing": "0.04em",
            "fontWeight": "700"
          }
        ],
        "body-lg": [
          "1.125rem",
          {
            "lineHeight": "1.75rem",
            "fontWeight": "400"
          }
        ]
      }
    }
  }
};

/* Warna jadi CSS variable (default = warna asli) supaya mode gelap cukup mengganti variabelnya. */
(function (c) {
  Object.keys(c).forEach(function (k) {
    var n = parseInt(c[k].slice(1), 16);
    c[k] = 'rgb(var(--c-' + k + ', ' + (n >> 16) + ' ' + ((n >> 8) & 255) + ' ' + (n & 255) + ') / <alpha-value>)';
  });
})(tailwind.config.theme.extend.colors);
