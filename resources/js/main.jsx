import { createRoot } from 'react-dom/client';
import App from './App';
import registerServiceWorker from './sw-register';
import { startLiveLight } from './live-light';

createRoot(document.getElementById('root')).render(<App />);
startLiveLight();

registerServiceWorker();
