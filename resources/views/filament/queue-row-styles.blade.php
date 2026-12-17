{{-- Queue row colours: green = with the doctor, yellow = next, gray = waiting, blue = completed, red = cancelled. --}}
<style>
    .fi-ta-row.queue-row-in-consultation { background-color: color-mix(in oklab, var(--success-500) 18%, transparent) !important; }
    .fi-ta-row.queue-row-next { background-color: color-mix(in oklab, var(--warning-500) 20%, transparent) !important; }
    .fi-ta-row.queue-row-waiting { background-color: color-mix(in oklab, var(--gray-500) 10%, transparent) !important; }
    .fi-ta-row.queue-row-completed { background-color: color-mix(in oklab, var(--info-500) 12%, transparent) !important; }
    .fi-ta-row.queue-row-cancelled { background-color: color-mix(in oklab, var(--danger-500) 12%, transparent) !important; opacity: .8; }
    .fi-ta-row.queue-row-in-consultation > td:first-child { border-inline-start: 4px solid var(--success-500); }
    .fi-ta-row.queue-row-next > td:first-child { border-inline-start: 4px solid var(--warning-500); }
    .fi-ta-row.queue-row-waiting > td:first-child { border-inline-start: 4px solid var(--gray-400); }
    .fi-ta-row.queue-row-completed > td:first-child { border-inline-start: 4px solid var(--info-500); }
    .fi-ta-row.queue-row-cancelled > td:first-child { border-inline-start: 4px solid var(--danger-500); }
</style>
