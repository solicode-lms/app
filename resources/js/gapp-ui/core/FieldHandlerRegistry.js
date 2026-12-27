/**
 * Registre central des traitements nommés (`Handlers`) pour la directive YAML `on_change`
 * sans jamais embarquer de code exécutable dans les fichiers YAML.
 */
const handlers = new Map();

export const FieldHandlerRegistry = {
    register(name, fn) {
        if (typeof name === 'string' && name.trim() !== '' && typeof fn === 'function') {
            handlers.set(name.trim(), fn);
        }
    },

    has(name) {
        return typeof name === 'string' && handlers.has(name.trim());
    },

    invoke(name, context) {
        if (typeof name !== 'string') return undefined;
        const fn = handlers.get(name.trim());
        if (typeof fn !== 'function') return undefined;
        return fn(context);
    },

    unregister(name) {
        if (typeof name === 'string') {
            handlers.delete(name.trim());
        }
    },
};
