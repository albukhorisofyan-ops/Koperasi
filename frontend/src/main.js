import { createApp } from 'vue'
import '@fontsource/baloo-2/400.css'
import '@fontsource/baloo-2/700.css'
import './styles/theme.css'
import App from './App.vue'
import router from './router'

const app = createApp(App)

app.use(router)

app.mount('#app')
