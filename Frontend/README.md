# Library Lending Management

React, Tailwind CSS and Vite. Data and sign-in come from the Laravel API in `../backend`.

Start the backend first (`php artisan serve` in `../backend`), then:

    npm install
    npm run dev      # start the app
    npm test         # check the lending rules
    npm run build    # production build in dist/

- `src/data/entities.js`: sections, form fields and foreign keys
- `src/data/seed.js`: sample records for the tests
- `src/lib/api.js`: API calls, and translating records to and from the API
- `src/lib/access.js`: which permission each section needs
- `src/lib/records.js`: labels, choices and form checks
- `src/hooks/useLibrary.js`: loaded data and undo
- `src/hooks/useSession.js`: signing in and out
- `vite.config.js`: the backend's address
- `src/components/`: the screens
- `project/`: the original design files, not used by the app
