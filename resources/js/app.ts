import { createPinia } from 'pinia';
import { createApp } from 'vue';
import App from '@/App.vue';
import { router } from '@/router';
import { onAccountDisabled, onUnauthorized } from '@/services/http';
import { useAuthStore } from '@/stores/auth';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

onUnauthorized(() => {
    const auth = useAuthStore(pinia);

    if (auth.token !== null) {
        auth.clear();
        void router.push({ name: 'login', query: { expired: '1' } });
    }
});

onAccountDisabled(() => {
    const auth = useAuthStore(pinia);

    if (auth.token !== null) {
        auth.clear();
        void router.push({ name: 'login', query: { reason: 'disabled' } });
    }
});

app.mount('#app');
