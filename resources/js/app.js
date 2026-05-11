import './bootstrap';
import { createApp } from 'vue';
import RecordManager from './components/RecordManager.vue';

const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
}
window.axios.defaults.headers.common['Accept'] = 'application/json';

createApp(RecordManager).mount('#app');
