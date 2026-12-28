'use strict';

const statusDialog = document.getElementById('status-dialog');
const deleteDialog = document.getElementById('delete-dialog');
const statusForm = document.getElementById('status-form');
const statusChoice = document.getElementById('status-choice');
const eventField = document.getElementById('event-field');
const eventValue = document.getElementById('event-value');

function updateStatusFields(focusValue = false) {
    const accepted = statusChoice.value === 'accepted';
    eventField.hidden = !accepted;
    eventValue.disabled = !accepted;
    eventValue.required = accepted;
    document.getElementById('status-description').textContent = statusChoice.selectedOptions[0]?.dataset.description || '';
    if (accepted && focusValue) eventValue.focus();
}

function openDialog(dialog, trigger) {
    dialog.querySelector('[name="id"]').value = trigger.dataset.id;
    dialog.querySelector('.dialog-couple').textContent = trigger.dataset.couple;
    dialog.showModal();
}

document.querySelectorAll('[data-status-trigger]').forEach(trigger => {
    trigger.addEventListener('click', () => {
        statusChoice.value = trigger.dataset.status;
        eventValue.value = (trigger.dataset.value || '').replace('.', ',');
        updateStatusFields();
        openDialog(statusDialog, trigger);
    });
});
statusChoice.addEventListener('change', () => updateStatusFields(true));

document.querySelectorAll('[data-delete-trigger]').forEach(trigger => {
    trigger.addEventListener('click', () => openDialog(deleteDialog, trigger));
});
document.querySelectorAll('[data-close-dialog]').forEach(button => {
    button.addEventListener('click', () => button.closest('dialog').close());
});
