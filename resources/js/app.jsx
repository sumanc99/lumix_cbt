import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';

createInertiaApp({
    title: (title) => (title ? `${title} — Lumix CBT` : 'Lumix CBT'),
    pages: './Pages',
});
