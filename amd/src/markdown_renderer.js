// This file is part of Moodle - https://moodle.org/

define([], function() {
    const escapeHtml = text => text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const renderInline = text => escapeHtml(text)
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');

    const render = text => {
        const blocks = String(text || '').split(/```/);
        return blocks.map((block, index) => {
            if (index % 2 === 1) {
                return '<pre><code>' + escapeHtml(block.trim()) + '</code></pre>';
            }
            return renderInline(block).replace(/\n/g, '<br>');
        }).join('');
    };

    return {render: render};
});
