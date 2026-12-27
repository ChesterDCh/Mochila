# Mochila Frontend

Vue.js 3 + Vite frontend application for the Mochila project.

## Project Setup

```bash
# Install dependencies
npm install

# Development server
npm run dev

# Build for production
npm run build

# Preview production build
npm run preview

# Lint with ESLint
npm run lint
```

## Features

- Vue 3 with Composition API
- Vite for lightning-fast development
- Vue Router for client-side routing
- Pinia for state management
- Axios for API calls
- TypeScript support
- ESLint for code quality

## Project Structure

```
src/
├── components/       # Reusable Vue components
├── views/           # Page components
├── stores/          # Pinia stores
├── router/          # Vue Router configuration
├── assets/          # Static assets
├── App.vue          # Root component
├── main.js          # Entry point
└── style.css        # Global styles
```

## Environment Variables

Create a `.env` file based on `.env.example`:

```env
VITE_API_URL=http://localhost/api
```

## Docker

When running with Docker, the frontend is available at:
- Development: `http://localhost:5173` (with HMR)
- Production: `http://localhost` (via Nginx)

## API Integration

Use Axios to call the Laravel backend API:

```js
import axios from 'axios'

// The proxy is configured in vite.config.js
// /api/* requests are forwarded to the backend
axios.get('/api/users').then(response => {
  console.log(response.data)
})
```

## Further Reference

- [Vue.js Documentation](https://vuejs.org/)
- [Vite Documentation](https://vitejs.dev/)
- [Vue Router Documentation](https://router.vuejs.org/)
- [Pinia Documentation](https://pinia.vuejs.org/)
