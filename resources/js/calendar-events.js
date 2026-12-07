export const mergeCalendarEvents = (serverEvents = [], localEvents = []) => {
    const identities = (event) => [event.task_id, event.id, event.client_uuid, event.clientUuid, event.taskClientUuid].filter(Boolean).map(String);
    const serverKeys = new Set(serverEvents.flatMap(identities));
    const uniqueLocalEvents = localEvents.filter((event) => {
        return !identities(event).some((key) => serverKeys.has(key));
    });

    return [...serverEvents, ...uniqueLocalEvents];
};

export const calendarEventsForDate = (events = [], date) => events.filter((event) => event.start === date);
