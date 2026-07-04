// assets/admin.js
import { startStimulusApp } from '@symfony/stimulus-bridge';
import MarkdownEditor from './controllers/markdown_editor_controller.js';
import './styles/app.css';

const app = startStimulusApp();
app.register('markdown-editor', MarkdownEditor);
