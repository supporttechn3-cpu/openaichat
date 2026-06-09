// This file is part of Moodle - https://moodle.org/

define(['local_openaichat/markdown_renderer'], function(Markdown) {
    const add = (container, role, message) => {
        const item = document.createElement('article');
        item.className = 'local-openaichat__message local-openaichat__message--' + role;
        item.innerHTML = Markdown.render(message);
        container.appendChild(item);
        container.scrollTop = container.scrollHeight;
    };

    const clear = container => {
        container.innerHTML = '';
    };

    return {add: add, clear: clear};
});
