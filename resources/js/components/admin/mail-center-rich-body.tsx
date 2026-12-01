import { Extension } from '@tiptap/core';
import TextAlign from '@tiptap/extension-text-align';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { useEffect, useState } from 'react';

import { emailLink } from './mail-center-body-format';

const designs = ['banner', 'callout', 'section', 'note'];

const extensions = [
  Extension.create({
    name: 'mailDesign',
    addGlobalAttributes() {
      return [{
        types: ['heading', 'paragraph'],
        attributes: {
          mailDesign: {
            default: null,
            parseHTML: element => {
              const design = element.getAttribute('data-mail-design') ?? '';
              return designs.includes(design) ? design : null;
            },
            renderHTML: ({ mailDesign }) => designs.includes(mailDesign) ? { 'data-mail-design': mailDesign } : {},
          },
        },
      }];
    },
  }),
  StarterKit.configure({
    strike: false,
    link: { autolink: false, linkOnPaste: false, openOnClick: false, isAllowedUri: url => emailLink(url) !== null },
  }),
  TextAlign.extend({
    addGlobalAttributes() {
      return [{
        types: this.options.types,
        attributes: {
          textAlign: {
            default: null,
            parseHTML: element => {
              const align = element.getAttribute('data-mail-alignment') ?? '';
              return this.options.alignments.includes(align) ? align : null;
            },
            renderHTML: ({ textAlign }) => this.options.alignments.includes(textAlign) ? { 'data-mail-alignment': textAlign } : {},
          },
        },
      }];
    },
  }).configure({ types: ['heading', 'paragraph'] }),
];

type Props = { id?: string; allowDesign?: boolean; value: string; onChange: (value: string) => void; t: (en: string, ar: string) => string };

export default function RichMailBody({ id = 'mail-body', allowDesign = false, value, onChange, t }: Props) {
  const [link, setLink] = useState<string | null>(null);
  const [linkInvalid, setLinkInvalid] = useState(false);
  const editor = useEditor({
    extensions,
    content: value,
    textDirection: 'auto',
    injectNonce: document.querySelector<HTMLScriptElement>('script[nonce]')?.nonce,
    editorProps: {
      attributes: {
        id,
        'aria-labelledby': `${id}-label`,
        'aria-multiline': 'true',
        class: 'mail-center__rich-body mail-center__formatted',
        role: 'textbox',
      },
      // Clipboard transfers only text. Drop cannot insert external HTML or files.
      handleDOMEvents: {
        paste: (view, event) => {
          event.preventDefault();
          const text = event.clipboardData?.getData('text/plain');
          if (text) view.pasteText(text, event);
          return true;
        },
        click: (_view, event) => {
          if (event.target instanceof Element && event.target.closest('a')) event.preventDefault();
          return false;
        },
        drop: (_view, event) => { event.preventDefault(); return true; },
      },
    },
    onUpdate: ({ editor: current }) => onChange(current.isEmpty ? '' : current.getHTML()),
  });
  const states = useEditorState({
    editor,
    selector: ({ editor: current }) => ({
      block: current?.isActive('heading') ? 'heading' : 'paragraph',
      design: current?.getAttributes('heading').mailDesign ?? current?.getAttributes('paragraph').mailDesign ?? '',
      bold: current?.isActive('bold'),
      italic: current?.isActive('italic'),
      underline: current?.isActive('underline'),
      heading: current?.isActive('heading', { level: 2 }),
      bullets: current?.isActive('bulletList'),
      numbers: current?.isActive('orderedList'),
      quote: current?.isActive('blockquote'),
      link: current?.isActive('link'),
      align: ['left', 'center', 'right', 'justify'].find(textAlign => current?.isActive({ textAlign })) ?? '',
    }),
  });

  useEffect(() => {
    if (editor?.isInitialized && (editor.isEmpty ? '' : editor.getHTML()) !== value) {
      editor.commands.setContent(value, { emitUpdate: false });
    }
  }, [editor, value]);

  if (!editor) return null;

  const controls = [
    { label: t('Bold', 'عريض'), active: states?.bold, run: () => editor.chain().focus().toggleBold().run() },
    { label: t('Italic', 'مائل'), active: states?.italic, run: () => editor.chain().focus().toggleItalic().run() },
    { label: t('Underline', 'تسطير'), active: states?.underline, run: () => editor.chain().focus().toggleUnderline().run() },
    { label: t('Heading', 'عنوان'), active: states?.heading, run: () => editor.chain().focus().toggleHeading({ level: 2 }).run() },
    { label: t('Bulleted list', 'قائمة نقطية'), active: states?.bullets, run: () => editor.chain().focus().toggleBulletList().run() },
    { label: t('Numbered list', 'قائمة مرقّمة'), active: states?.numbers, run: () => editor.chain().focus().toggleOrderedList().run() },
    { label: t('Quote', 'اقتباس'), active: states?.quote, run: () => editor.chain().focus().toggleBlockquote().run() },
  ];
  return <>
    <div className="mail-center__actions mail-center__format" role="group" aria-label={t('Message formatting', 'أدوات تنسيق الرسالة')}>
      {controls.map(({ label, active, run }) => <button key={label} className="mail-center__button" type="button" aria-pressed={Boolean(active)} onClick={run}>{label}</button>)}
      <button type="button" className="mail-center__button" aria-expanded={link !== null} onClick={() => {
        setLink(link === null ? editor.getAttributes('link').href ?? '' : null);
        setLinkInvalid(false);
      }}>{t('Link', 'رابط')}</button>
      {states?.link && <button type="button" className="mail-center__button" onClick={() => editor.chain().focus().unsetLink().run()}>{t('Remove link', 'أزل الرابط')}</button>}
    </div>
    {link !== null && <div>
      <label htmlFor="mail-rich-link">{t('Link URL', 'عنوان الرابط')}</label>
      <input id="mail-rich-link" dir="ltr" inputMode="url" value={link} aria-invalid={linkInvalid} onChange={event => { setLink(event.target.value); setLinkInvalid(false); }} />
      <button type="button" className="mail-center__button" onClick={() => {
        const href = emailLink(link);
        if (!href) {
          setLinkInvalid(true);
          return;
        }
        if (editor.state.selection.empty && !editor.isActive('link')) {
          editor.chain().focus().insertContent({ type: 'text', text: href, marks: [{ type: 'link', attrs: { href } }] }).run();
        } else {
          editor.chain().focus().extendMarkRange('link').setLink({ href }).run();
        }
        setLink(null);
      }}>{t('Insert link', 'إدراج الرابط')}</button>
      {linkInvalid && <p role="alert" className="mail-center__errors">{t('Enter a valid HTTPS or HTTP address.', 'أدخل عنوان HTTPS أو HTTP صالحًا.')}</p>}
    </div>}
    {allowDesign && <label>{t('Block appearance', 'مظهر الفقرة')}
      <select value={states?.design ?? ''} onChange={event => {
        editor.chain().focus().updateAttributes(states?.block ?? 'paragraph', { mailDesign: event.target.value || null }).run();
      }}>
        <option value="">{t('Default', 'افتراضي')}</option>
        <option value="banner">{t('Banner', 'شريط عنوان')}</option>
        <option value="callout">{t('Callout', 'مربع بارز')}</option>
        <option value="section">{t('Section line', 'خط القسم')}</option>
        <option value="note">{t('Note', 'ملاحظة')}</option>
      </select>
    </label>}
    <label>{t('Alignment', 'المحاذاة')}
      <select value={states?.align ?? ''} onChange={event => {
        const align = event.target.value;
        if (align) editor.commands.setTextAlign(align);
        else editor.commands.unsetTextAlign();
      }}>
        <option value="">{t('Automatic', 'تلقائية')}</option>
        <option value="left">{t('Left', 'يسار')}</option>
        <option value="center">{t('Center', 'وسط')}</option>
        <option value="right">{t('Right', 'يمين')}</option>
        <option value="justify">{t('Justified', 'ضبط')}</option>
      </select>
    </label>
    <EditorContent editor={editor} />
  </>;
}
