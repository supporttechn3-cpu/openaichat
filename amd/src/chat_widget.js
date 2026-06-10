// This file is part of Moodle - https://moodle.org/

define(['core/ajax', 'core/notification', 'local_openaichat/message_list'], function(Ajax, Notification, MessageList) {
    const call = (method, args) => Ajax.call([{methodname: method, args: args}])[0];

    const setOpen = (root, courseid, open) => {
        root.classList.toggle('is-open', open);
        root.querySelector('[data-action="toggle"]').setAttribute('aria-expanded', open ? 'true' : 'false');
        call('local_openaichat_toggle_widget_state', {courseid: courseid, open: open}).catch(function() {});
    };

    const init = config => {
        const root = document.querySelector('[data-region="local-openaichat"][data-courseid="' + config.courseid + '"]');
        if (!root) {
            return;
        }

        const messages = root.querySelector('[data-region="messages"]');
        const form = root.querySelector('[data-region="form"]');
        const input = root.querySelector('[data-region="input"]');
        const typing = root.querySelector('[data-region="typing"]');
        typing.style.display = 'none';

        const resetComposer = () => {
            input.disabled = false;
            typing.style.display = 'none';
            input.focus();
        };

        root.querySelector('[data-action="toggle"]').addEventListener('click', () => {
            setOpen(root, config.courseid, !root.classList.contains('is-open'));
        });
        root.querySelector('[data-action="close"]').addEventListener('click', () => setOpen(root, config.courseid, false));
        root.querySelector('[data-action="clear"]').addEventListener('click', () => {
            call('local_openaichat_clear_history', {
                courseid: config.courseid,
                sesskey: config.sesskey
            }).then(() => {
                MessageList.clear(messages);
                resetComposer();
            }).catch(error => {
                Notification.exception(error);
                resetComposer();
            });
        });

        call('local_openaichat_get_history', {courseid: config.courseid}).then(history => {
            MessageList.clear(messages);
            history.forEach(item => MessageList.add(messages, item.role, item.message));
        }).catch(Notification.exception);

        input.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                form.dispatchEvent(new Event('submit', {cancelable: true}));
            }
        });

        form.addEventListener('submit', event => {
            event.preventDefault();
            const value = input.value.trim();
            typing.style.display = 'none';
            if (!value) {
                return;
            }

            input.value = '';
            input.disabled = true;
            typing.style.display = '';
            MessageList.add(messages, 'user', value);

            call('local_openaichat_send_message', {
                courseid: config.courseid,
                message: value,
                sesskey: config.sesskey
            }).then(response => {
                MessageList.add(messages, 'assistant', response.answer);
                resetComposer();
            }).catch(error => {
                Notification.exception(error);
                MessageList.add(messages, 'assistant', 'The assistant could not respond right now. Please try again.');
                resetComposer();
            });
        });
    };

    return {init: init};
});
