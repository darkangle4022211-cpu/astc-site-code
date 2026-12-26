import './globals.css';

export const metadata = {
  metadataBase: new URL('https://astc.ptut.edu.pk'),
  title: {
    default: 'ASTC — Academic Support & Training Center | Powered by PTUT',
    template: '%s',
  },
  description:
    'Instructor-led technical training, paid and unpaid internships, and venture support at Punjab Tianjin University of Technology, Lahore.',
  icons: { icon: '/brand/favicon-32.png', apple: '/brand/apple-touch-icon.png' },
  openGraph: {
    title: 'ASTC — Academic Support & Training Center',
    description: 'Twelve programs for Summer 2026 across three credential tiers.',
    type: 'website',
    images: ['/brand/astc-logo-1200.png'],
  },
};

export const viewport = {
  themeColor: '#05070C',
  width: 'device-width',
  initialScale: 1,
  viewportFit: 'cover',
};

export default function RootLayout({ children }) {
  // `js` is set here rather than by an inline script: React always hydrates,
  // and the reveal styles are scoped to `.js` so that a JS-less render shows
  // every card rather than hiding them forever.
  return (
    <html lang="en" className="js">
      <head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossOrigin="anonymous" />
        <link
          href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
          rel="stylesheet"
        />
      </head>
      <body>{children}</body>
    </html>
  );
}
