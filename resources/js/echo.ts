import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global {
    interface Window {
        Pusher: typeof Pusher;
    }
}

window.Pusher = Pusher;

const appKey = import.meta.env.VITE_REVERB_APP_KEY;

export const nexusEcho = appKey
    ? new Echo({
          broadcaster: 'reverb',
          key: appKey,
          wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
          wsPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
          wssPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
          forceTLS: (import.meta.env.VITE_REVERB_SCHEME || 'http') === 'https',
          enabledTransports: ['ws', 'wss'],
      })
    : null;
