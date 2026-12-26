// Article editor of the admin panel: the same Tiptap setup as components/admin/RichEditor.tsx, so
// documents stay compatible. Bundled by the deploy workflow into public/assets/js/editor.js.
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';

const root = document.querySelector('[data-editor]');
if (root) {
  const field = document.querySelector('input[name="body"]');

  const commands = {
    bold: (c) => c.toggleBold(),
    italic: (c) => c.toggleItalic(),
    strike: (c) => c.toggleStrike(),
    h2: (c) => c.toggleHeading({ level: 2 }),
    h3: (c) => c.toggleHeading({ level: 3 }),
    bullet: (c) => c.toggleBulletList(),
    ordered: (c) => c.toggleOrderedList(),
    quote: (c) => c.toggleBlockquote(),
    rule: (c) => c.setHorizontalRule(),
    undo: (c) => c.undo(),
    redo: (c) => c.redo(),
    link: (c, editor) => {
      const url = window.prompt('آدرس لینک (خالی = حذف لینک)', editor.getAttributes('link').href || 'https://');
      if (url === null) return c;
      const range = c.extendMarkRange('link');
      return url.trim() === '' ? range.unsetLink() : range.setLink({ href: url.trim() });
    },
    image: (c) => {
      const src = window.prompt('آدرس تصویر (https://…)');
      return src && src.trim() ? c.setImage({ src: src.trim() }) : c;
    },
  };
  const active = {
    bold: ['bold'], italic: ['italic'], strike: ['strike'], h2: ['heading', { level: 2 }],
    h3: ['heading', { level: 3 }], bullet: ['bulletList'], ordered: ['orderedList'], quote: ['blockquote'], link: ['link'],
  };

  const editor = new Editor({
    element: root.querySelector('[data-editor-content]'),
    extensions: [
      StarterKit.configure({ heading: { levels: [2, 3] }, link: { openOnClick: false } }),
      Image,
      Placeholder.configure({ placeholder: 'متن مقاله را اینجا بنویس…' }),
    ],
    content: JSON.parse(field.value),
    editorProps: { attributes: { dir: 'rtl', class: 'rich text-lg leading-loose' } },
    onUpdate: ({ editor }) => {
      field.value = JSON.stringify(editor.getJSON());
      field.dispatchEvent(new Event('input', { bubbles: true }));
    },
    onTransaction: ({ editor }) => {
      Object.entries(active).forEach(([name, args]) => {
        root.querySelector(`[data-cmd="${name}"]`).setAttribute('aria-pressed', String(editor.isActive(...args)));
      });
    },
  });

  root.addEventListener('click', (e) => {
    const button = e.target.closest('[data-cmd]');
    if (button) commands[button.dataset.cmd](editor.chain().focus(), editor).run();
  });
}
