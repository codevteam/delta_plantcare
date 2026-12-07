export const TASK_STATUS_DOT_CLASSES = Object.freeze({
    active: 'bg-emerald-500',
    overdue: 'bg-rose-500',
    rejected: 'bg-rose-500',
    postponed: 'bg-amber-400',
    completed: 'bg-stone-400',
});

export const taskVisualStatus = (status, dueDate, today) => {
    if (status === 'completed') return 'completed';
    if (status === 'rejected') return 'rejected';
    if (status === 'postponed') return dueDate < today ? 'overdue' : 'postponed';
    return dueDate < today ? 'overdue' : 'active';
};

export const taskStatusFromLabel = (label, labels) => {
    for (const [status, translatedLabel] of Object.entries(labels || {})) {
        if (typeof translatedLabel === 'string' && translatedLabel && label.includes(translatedLabel)) return status;
    }
    return 'active';
};

export const taskStatusDotClass = (status, dueDate = '9999-12-31', today = '0000-01-01') =>
    TASK_STATUS_DOT_CLASSES[TASK_STATUS_DOT_CLASSES[status] ? status : taskVisualStatus(status, dueDate, today)] || TASK_STATUS_DOT_CLASSES.active;
