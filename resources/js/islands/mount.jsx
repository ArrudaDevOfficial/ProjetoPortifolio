import { createRoot } from 'react-dom/client';
import { registry } from './registry';

document.querySelectorAll('[data-react-island]').forEach(async (el) => {
    const name = el.dataset.reactIsland;
    const loader = registry[name];

    if (!loader) {
        console.error(`React island "${name}" não está registrado em registry.js`);
        return;
    }

    const props = el.dataset.initialProps ? JSON.parse(el.dataset.initialProps) : {};
    const { default: Component } = await loader();

    createRoot(el).render(<Component {...props} />);
});
