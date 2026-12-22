# Changelog

## 0.1.4 - 2026-12-23

- The four stats now sit in one bordered panel split by dividers (2×2 on small screens) instead of separate shadowed cards.
- Stat icons are plain and neutral; only the healthy-destinations icon turns red when a destination has a problem.

## 0.1.3 - 2026-12-22

- `container` `'flux-main'` is now full width, like `<flux:main>`. Use the new `'flux-main-container'` for the earlier max-w-7xl width.

## 0.1.2 - 2026-12-22

- New `container` value `'flux-main'`: wraps the panel in `<flux:main container>`, for Flux sidebar layouts whose pages bring their own `<flux:main>`.

## 0.1.1 - 2026-12-22

- A failed retry now shows its own reason instead of destination errors from an earlier attempt.
- The last-run details (who and which type) always belong to the run that finished, also when a duplicate request was skipped meanwhile.

## 0.1.0 - 2026-12-22

First release.

- Backup panel built with Livewire 4 and Flux UI (free): KPI cards, destination health, backup files with download and delete.
- Full, database-only and files-only backups as queued jobs, and a cleanup button.
- One run at a time per process, through a cache flag that has an owner token and a lock held while the job runs.
- Failure reasons taken from spatie's failure events. A warning when only some destinations failed.
- Configurable routes, layout, container, Gate abilities (including a separate `download` ability), queue, cache store, timeouts and an optional schedule.
- English and Indonesian translations.
