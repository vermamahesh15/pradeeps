import { router, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { ActivityIndicator, Alert, Image, KeyboardAvoidingView, Linking, Platform, Pressable, RefreshControl, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import * as ImagePicker from 'expo-image-picker';
import BlogRichEditor from '../../components/BlogRichEditor';
import { useAuth } from '../../context/AuthContext';
import { API_URL, getModule, postAction, uploadAdminMedia, uploadBlogImage } from '../../lib/api';

type Item = Record<string, unknown>;
type Field = { key: string; label: string; multiline?: boolean; secure?: boolean; keyboard?: 'email-address' | 'numeric' | 'url'; choices?: string[] };
type ModuleDefinition = { title: string; description: string; createAction?: string; updateAction?: string; deleteAction?: string; fields: Field[]; titleKey: string; subtitleKeys: string[] };
const definitions: Record<string, ModuleDefinition> = {
  authors: { title: 'Authors & writers', description: 'Manage author profiles and admin accounts.', createAction: 'save_author', updateAction: 'save_author', deleteAction: 'delete_author', titleKey: 'name', subtitleKeys: ['email', 'role', 'status'], fields: [{ key: 'name', label: 'Full name' }, { key: 'email', label: 'Email address', keyboard: 'email-address' }, { key: 'password', label: 'Password · leave blank to keep current', secure: true }, { key: 'role', label: 'Role · author, admin, or super_admin' }, { key: 'status', label: 'Status · active or inactive' }, { key: 'designation', label: 'Designation' }, { key: 'location', label: 'Location' }, { key: 'section_badge', label: 'Profile badge' }, { key: 'biography', label: 'Biography', multiline: true }, { key: 'inspiring_quote', label: 'Featured quote', multiline: true }, { key: 'stat_badges', label: 'Profile stats / badges' }, { key: 'facebook_link', label: 'Facebook URL', keyboard: 'url' }, { key: 'twitter_link', label: 'Twitter / X URL', keyboard: 'url' }, { key: 'linkedin_link', label: 'LinkedIn URL', keyboard: 'url' }, { key: 'whatsapp_link', label: 'WhatsApp URL', keyboard: 'url' }, { key: 'youtube_link', label: 'YouTube URL', keyboard: 'url' }, { key: 'instagram_link', label: 'Instagram URL', keyboard: 'url' }] },
  blogs: { title: 'Blogs', description: 'Create and edit an article with the same publishing, SEO and featured image fields as the website editor.', createAction: 'save_blog', updateAction: 'save_blog', deleteAction: 'delete_blog', titleKey: 'title', subtitleKeys: ['status', 'category_name', 'author'], fields: [{ key: 'title', label: 'Title (Hindi) *' }, { key: 'en_title', label: 'English title · used for URL slug' }, { key: 'category_id', label: 'Category *' }, { key: 'slug', label: 'URL slug · generated from English title if blank' }, { key: 'excerpt', label: 'Excerpt / summary', multiline: true }, { key: 'is_doha_book', label: 'Doha book', choices: ['0', '1'] }, { key: 'ad_content_language', label: 'Article language for ad eligibility', choices: ['Hindi', 'Awadhi', 'Other'] }, { key: 'article_ads_enabled', label: 'Advertisements on this article', choices: ['1', '0'] }, { key: 'content', label: 'Full content *', multiline: true }, { key: 'status', label: 'Post status', choices: ['draft', 'pending', 'published', 'rejected', 'archived'] }, { key: 'author', label: 'Author name' }, { key: 'seo_title', label: 'SEO title' }, { key: 'canonical_url', label: 'Canonical URL', keyboard: 'url' }, { key: 'meta_keywords', label: 'Meta keywords' }, { key: 'meta_description', label: 'Meta description', multiline: true }, { key: 'og_image', label: 'Custom social image path or URL' }] },
  categories: { title: 'Categories', description: 'Organize blog posts into categories.', createAction: 'save_category', updateAction: 'save_category', deleteAction: 'delete_category', titleKey: 'name', subtitleKeys: ['slug'], fields: [{ key: 'name', label: 'Category name' }, { key: 'slug', label: 'Slug' }] },
  donations: { title: 'Donations', description: 'Review contributions and update payment status.', titleKey: 'full_name', subtitleKeys: ['receipt_no', 'amount', 'mobile'], fields: [] },
  gallery: { title: 'Gallery bank', description: 'Upload multiple images with a shared alt title, preview them, and remove items from the gallery bank.', createAction: 'save_gallery', deleteAction: 'delete_gallery', titleKey: 'title', subtitleKeys: ['created_at'], fields: [{ key: 'title', label: 'Alt title · applies to all uploads' }] },
  newspaper: { title: 'Newspaper cuttings', description: 'Upload multiple press clippings with a shared alt title, preview them, and remove items from the collection.', createAction: 'save_newspaper', deleteAction: 'delete_newspaper', titleKey: 'title', subtitleKeys: ['created_at'], fields: [{ key: 'title', label: 'Alt title · applies to all selected' }] },
  green_gang_stickers: { title: 'Green Gang stickers', description: 'Upload one or more shareable stickers, set their title, tagline, order and public visibility, preview them, and remove items.', createAction: 'save_sticker', updateAction: 'save_sticker', deleteAction: 'delete_sticker', titleKey: 'title', subtitleKeys: ['tagline', 'status'], fields: [{ key: 'title', label: 'Sticker title · optional for multiple images' }, { key: 'tagline', label: 'Tagline / description' }, { key: 'sort_order', label: 'Display order', keyboard: 'numeric' }, { key: 'status', label: 'Status', choices: ['active', 'hidden'] }] },
  volunteers: { title: 'Volunteers', description: 'Find volunteer records, edit member details and update membership status.', updateAction: 'save_volunteer', deleteAction: 'delete_volunteer', titleKey: 'full_name', subtitleKeys: ['volunteer_id', 'phone', 'email'], fields: [{ key: 'full_name', label: 'Full name' }, { key: 'father_name', label: 'Father name' }, { key: 'email', label: 'Email address', keyboard: 'email-address' }, { key: 'phone', label: 'Phone' }, { key: 'gender', label: 'Gender · Male, Female, Other' }, { key: 'dob', label: 'Date of birth · YYYY-MM-DD' }, { key: 'state', label: 'State' }, { key: 'district', label: 'District' }, { key: 'pincode', label: 'Pincode' }, { key: 'occupation', label: 'Occupation' }, { key: 'status', label: 'Status · Active, Inactive, Pending' }] },
};
const donationSettingsFields: Field[] = [{ key: 'org_name', label: 'Organization name' }, { key: 'account_name', label: 'Account holder name' }, { key: 'bank_name', label: 'Bank name' }, { key: 'account_number', label: 'Account number' }, { key: 'ifsc', label: 'IFSC' }, { key: 'upi_id', label: 'UPI ID' }, { key: 'phone', label: 'Contact phone' }, { key: 'email', label: 'Contact email', keyboard: 'email-address' }, { key: 'qr_code', label: 'QR code image path or URL' }, { key: 'thank_you_msg', label: 'Thank you message', multiline: true }];
const stringify = (value: unknown) => value == null ? '' : String(value);
const imageUri = (value: string) => {
  if (!value) return '';
  if (/^(https?:|file:|content:|ph:)/i.test(value)) return value;
  return new URL(`/${value.replace(/^\/+/, '')}`, API_URL).toString();
};
const transliterate = (value: string) => {
  const map: Record<string, string> = { 'अ': 'a', 'आ': 'aa', 'इ': 'i', 'ई': 'ee', 'उ': 'u', 'ऊ': 'oo', 'ऋ': 'ri', 'ए': 'e', 'ऐ': 'ai', 'ओ': 'o', 'औ': 'au', 'क': 'k', 'ख': 'kh', 'ग': 'g', 'घ': 'gh', 'ङ': 'ng', 'च': 'ch', 'छ': 'chh', 'ज': 'j', 'झ': 'jh', 'ञ': 'ny', 'ट': 't', 'ठ': 'th', 'ड': 'd', 'ढ': 'dh', 'ण': 'n', 'त': 't', 'थ': 'th', 'द': 'd', 'ध': 'dh', 'न': 'n', 'प': 'p', 'फ': 'f', 'ब': 'b', 'भ': 'bh', 'म': 'm', 'य': 'y', 'र': 'r', 'ल': 'l', 'व': 'v', 'श': 'sh', 'ष': 'sh', 'स': 's', 'ह': 'h', 'ा': 'a', 'ि': 'i', 'ी': 'ee', 'ु': 'u', 'ू': 'oo', 'ृ': 'ri', 'े': 'e', 'ै': 'ai', 'ो': 'o', 'ौ': 'au', 'ं': 'n', 'ँ': 'n', 'ः': 'h', '्': '', '़': '', '।': '.', '॥': '.' };
  return [...value].map(char => map[char] ?? char).join('').replace(/[^a-zA-Z0-9\s-]/g, ' ').replace(/\s+/g, ' ').trim();
};
const slugForBlog = (value: string) => value.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, '');
function withAutoBlogSeo(draft: Item, categories: Item[], previous?: Item, force = false): Item {
  const title = stringify(draft.title).trim();
  const enTitle = stringify(draft.en_title).trim();
  const category = categories.find(item => String(item.id ?? item.slug ?? '') === stringify(draft.category_id));
  const slug = stringify(draft.slug).trim() || slugForBlog(enTitle || transliterate(title));
  const source = (stringify(draft.excerpt).trim() || stringify(draft.content).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim());
  const description = source.length > 160 ? `${source.slice(0, 157)}...` : source;
  const generated: Item = {
    seo_title: title ? `${title} | Pradeep Sarang` : '',
    canonical_url: slug ? `https://pradeepsarang.in/blog/${slug}` : '',
    meta_keywords: [title, stringify(category?.name), stringify(draft.author), 'डॉ. प्रदीप सारंग', 'अवधी साहित्य', 'Pradeep Sarang', 'आलेख व विचार'].filter(Boolean).filter((word, index, all) => all.indexOf(word) === index).join(', '),
    meta_description: description,
  };
  const result: Item = { ...draft, slug };
  for (const key of ['seo_title', 'canonical_url', 'meta_keywords', 'meta_description']) {
    const currentValue = stringify(draft[key]).trim();
    const previousValue = previous ? stringify(withAutoBlogSeoBase(previous, categories)[key]).trim() : '';
    if (force || !currentValue || (previous && currentValue === previousValue)) result[key] = generated[key];
  }
  return result;
}
function withAutoBlogSeoBase(draft: Item, categories: Item[]): Item {
  return withAutoBlogSeo(draft, categories, undefined, true);
}
export default function ModuleScreen() {
  const { module: rawModule } = useLocalSearchParams<{ module: string }>();
  const module = Array.isArray(rawModule) ? rawModule[0] : rawModule;
  const definition = module ? definitions[module] : undefined;
  const { token, user } = useAuth();
  const [items, setItems] = useState<Item[]>([]);
  const [categoryItems, setCategoryItems] = useState<Item[]>([]);
  const [settings, setSettings] = useState<Item>({});
  const [draft, setDraft] = useState<Item>({});
  const [selectedMedia, setSelectedMedia] = useState<ImagePicker.ImagePickerAsset[]>([]);
  const [editing, setEditing] = useState(false);
  const [showSettings, setShowSettings] = useState(false);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [saving, setSaving] = useState(false);
  const [uploadingImage, setUploadingImage] = useState(false);
  const [uploadingSocialImage, setUploadingSocialImage] = useState(false);
  const [translating, setTranslating] = useState(false);
  const [error, setError] = useState('');
  const [query, setQuery] = useState('');

  const load = useCallback(async (pull = false) => {
    if (!module || !token) return;
    if (pull) setRefreshing(true); else setLoading(true);
    setError('');
    try {
      const params = query.trim() ? `q=${encodeURIComponent(query.trim())}` : '';
      const result = await getModule<{ ok: true; items?: Item[]; settings?: Item }>(token, module, params);
      setItems(result.items ?? []);
      if (result.settings) setSettings(result.settings);
      if (module === 'blogs') {
        const categoryResult = await getModule<{ ok: true; items?: Item[] }>(token, 'categories');
        setCategoryItems(categoryResult.items ?? []);
      }
    } catch (e) { setError(e instanceof Error ? e.message : 'Could not load this module.'); }
    finally { setLoading(false); setRefreshing(false); }
  }, [module, token, query]);
  // This effect intentionally starts the initial module API request.
  // eslint-disable-next-line react-hooks/set-state-in-effect
  useEffect(() => { void load(); }, [load]);

  const beginCreate = () => { const seed: Item = module === 'authors' ? { role: 'author', status: 'active' } : module === 'blogs' ? { status: 'draft', author: user?.role === 'super_admin' ? 'डॉ. प्रदीप सारंग' : user?.name, article_ads_enabled: '1', ad_content_language: 'Hindi', is_doha_book: '0' } : module === 'green_gang_stickers' ? { status: 'active', sort_order: 0 } : {}; setSelectedMedia([]); setDraft(module === 'blogs' ? withAutoBlogSeo(seed, categoryItems) : seed); setEditing(true); setShowSettings(false); };
  const beginEdit = (item: Item) => { const next = { ...item, password: '', article_ads_enabled: item.article_ads_enabled ?? '1', ad_content_language: item.ad_content_language ?? (item.is_doha_book ? 'Awadhi' : 'Hindi') }; setSelectedMedia([]); setDraft(module === 'blogs' ? withAutoBlogSeo(next, categoryItems) : next); setEditing(true); setShowSettings(false); };
  const cancelForm = () => { setEditing(false); setDraft({}); setSelectedMedia([]); };

  const selectFeaturedImage = async () => {
    try {
      const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, aspect: [16, 9], quality: 0.88 });
      if (result.canceled || !result.assets[0]) return;
      const asset = result.assets[0];
      setDraft(current => ({ ...current, featured_image: asset.uri, banner_image: asset.uri, image_file_name: asset.fileName ?? '', image_mime_type: asset.mimeType ?? '' }));
    } catch (e) { setError(e instanceof Error ? e.message : 'Could not open your photo library.'); }
  };

  const selectSocialImage = async () => {
    try {
      const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, aspect: [1.91, 1], quality: 0.88 });
      if (result.canceled || !result.assets[0]) return;
      const asset = result.assets[0];
      setDraft(current => ({ ...current, og_image: asset.uri, og_image_file_name: asset.fileName ?? '', og_image_mime_type: asset.mimeType ?? '' }));
    } catch (e) { setError(e instanceof Error ? e.message : 'Could not open your photo library.'); }
  };

  const selectModuleImages = async () => {
    try {
      const multiple = !(module === 'green_gang_stickers' && Boolean(draft.id));
      const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsMultipleSelection: multiple, selectionLimit: multiple ? 30 : 1, quality: 0.9 });
      if (result.canceled) return;
      setSelectedMedia(result.assets);
    } catch (e) { setError(e instanceof Error ? e.message : 'Could not open your photo library.'); }
  };

  const translateBlogTitle = async (force = false) => {
    const title = stringify(draft.title).trim();
    if (!title || (!force && stringify(draft.en_title).trim())) return;
    setTranslating(true);
    let translated = '';
    try {
      const response = await fetch(`https://translate.googleapis.com/translate_a/single?client=gtx&sl=hi&tl=en&dt=t&q=${encodeURIComponent(title)}`);
      if (response.ok) {
        const result = await response.json();
        if (Array.isArray(result[0])) translated = result[0].map((part: unknown[]) => String(part[0] ?? '')).join('').trim();
      }
    } catch { translated = transliterate(title); }
    if (!translated) translated = transliterate(title);
    if (translated) {
      const titleCase = translated.replace(/\w\S*/g, word => word.charAt(0).toUpperCase() + word.slice(1));
      const slug = titleCase.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, '');
      setDraft(current => ({ ...current, en_title: titleCase, ...(!stringify(current.slug).trim() || force ? { slug } : {}) }));
    }
    setTranslating(false);
  };

  const save = async () => {
    if (!token || !definition) return;
    setSaving(true); setError('');
    const action = (draft.id ? definition.updateAction : definition.createAction);
    if (!action) return;
    try {
      if (module === 'gallery' || module === 'newspaper' || module === 'green_gang_stickers') {
        const target: 'gallery' | 'newspaper' | 'stickers' = module === 'green_gang_stickers' ? 'stickers' : module as 'gallery' | 'newspaper';
        const editingSticker = module === 'green_gang_stickers' && Boolean(draft.id);
        if (selectedMedia.length === 0 && !editingSticker) throw new Error('Choose at least one image to upload.');
        const files: (ImagePicker.ImagePickerAsset | null)[] = selectedMedia.length ? selectedMedia : [null];
        const sharedTitle = stringify(draft.title).trim();
        for (let index = 0; index < files.length; index += 1) {
          const asset = files[index];
          let image = stringify(draft.image).trim();
          if (asset) {
            setUploadingImage(true);
            const upload = await uploadAdminMedia(token, target, asset.uri, asset.fileName || `upload-${Date.now()}-${index + 1}.jpg`, asset.mimeType || 'image/jpeg');
            image = upload.path;
          }
          const sourceName = (asset?.fileName || 'Green Gang sticker').replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim();
          const title = sharedTitle
            ? (module === 'green_gang_stickers' && files.length > 1 ? `${sharedTitle} #${index + 1}` : sharedTitle)
            : (asset ? sourceName : stringify(draft.title).trim());
          const payload: Item = {
            ...draft,
            id: editingSticker ? Number(draft.id) : 0,
            title,
            image,
            sort_order: Number(draft.sort_order ?? 0) + index,
          };
          await postAction(token, action, payload);
        }
        cancelForm();
        await load();
        return;
      }
      let payload: Item = module === 'blogs' ? { ...withAutoBlogSeo(draft, categoryItems), id: Number(draft.id ?? 0) } : { ...draft, id: Number(draft.id ?? 0) };
      const cover = stringify(payload.featured_image).trim() || stringify(payload.banner_image).trim();
      if (module === 'blogs' && /^(file|content|ph):/i.test(cover)) {
        setUploadingImage(true);
        const upload = await uploadBlogImage(token, cover, stringify(payload.image_file_name) || 'blog-featured-image.jpg', stringify(payload.image_mime_type) || 'image/jpeg');
        payload = { ...payload, featured_image: upload.path, banner_image: upload.path };
      }
      const socialImage = stringify(payload.og_image).trim();
      if (module === 'blogs' && /^(file|content|ph):/i.test(socialImage)) {
        setUploadingSocialImage(true);
        const upload = await uploadBlogImage(token, socialImage, stringify(payload.og_image_file_name) || 'blog-social-image.jpg', stringify(payload.og_image_mime_type) || 'image/jpeg');
        payload = { ...payload, og_image: upload.path };
      }
      if (module === 'blogs' && !socialImage) payload = { ...payload, og_image: stringify(payload.featured_image).trim() || stringify(payload.banner_image).trim() };
      await postAction(token, action, payload);
      cancelForm(); await load();
    } catch (e) { setError(e instanceof Error ? e.message : 'Could not save changes.'); }
    finally { setSaving(false); setUploadingImage(false); setUploadingSocialImage(false); }
  };

  const updateBlogField = (key: string, value: string) => {
    setDraft(current => {
      const next: Item = { ...current, [key]: value };
      if (key === 'en_title' && !stringify(current.slug).trim()) {
        next.slug = value.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, '');
      }
      if (key === 'is_doha_book' && value === '1') { next.ad_content_language = 'Awadhi'; next.article_ads_enabled = '0'; }
      if (key === 'ad_content_language') next.article_ads_enabled = value === 'Awadhi' ? '0' : '1';
      return ['title', 'en_title', 'category_id', 'slug', 'excerpt', 'content', 'author'].includes(key) ? withAutoBlogSeo(next, categoryItems, current) : next;
    });
  };

  const fillBlogSeo = () => {
    setDraft(current => ({ ...withAutoBlogSeo(current, categoryItems, undefined, true), og_image: stringify(current.og_image).trim() || stringify(current.featured_image ?? current.banner_image) }));
  };

  const remove = (item: Item) => {
    if (!token || !definition?.deleteAction) return;
    Alert.alert('Delete this item?', `“${stringify(item[definition.titleKey]) || 'Selected item'}” will be deleted.`, [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Delete', style: 'destructive', onPress: async () => { try { await postAction(token, definition.deleteAction!, { id: Number(item.id) }); await load(); } catch (e) { setError(e instanceof Error ? e.message : 'Could not delete this item.'); } } },
    ]);
  };

  const setDonationStatus = async (item: Item, status: string) => {
    if (!token) return;
    try { await postAction(token, 'update_donation_status', { id: Number(item.id), status }); await load(); }
    catch (e) { setError(e instanceof Error ? e.message : 'Could not update donation.'); }
  };
  const setVolunteerStatus = async (item: Item, status: string) => {
    if (!token) return;
    try { await postAction(token, 'update_volunteer', { id: Number(item.id), status }); await load(); }
    catch (e) { setError(e instanceof Error ? e.message : 'Could not update volunteer.'); }
  };
  const shareBlog = async (item: Item, platform: 'whatsapp' | 'facebook') => {
    const slug = stringify(item.slug).trim();
    const url = stringify(item.canonical_url).trim() || `${new URL(API_URL).origin}/blog/${encodeURIComponent(slug)}`;
    const title = stringify(item.title).trim() || 'Pradeep Sarang article';
    const shareUrl = platform === 'whatsapp'
      ? `https://api.whatsapp.com/send?text=${encodeURIComponent(`${title}\n${url}`)}`
      : `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`;
    try { await Linking.openURL(shareUrl); }
    catch { setError(`Could not open ${platform === 'whatsapp' ? 'WhatsApp' : 'Facebook'} sharing.`); }
  };
  const saveSettings = async () => {
    if (!token) return;
    setSaving(true);
    try { await postAction(token, 'update_donation_settings', settings); setShowSettings(false); await load(); }
    catch (e) { setError(e instanceof Error ? e.message : 'Could not update donation settings.'); }
    finally { setSaving(false); }
  };
  const filtered = useMemo(() => {
    const needle = query.trim().toLowerCase();
    if (!needle || module === 'authors' || module === 'volunteers') return items;
    return items.filter(item => JSON.stringify(item).toLowerCase().includes(needle));
  }, [items, module, query]);

  if (!definition) return <SafeAreaView style={styles.safe}><View style={styles.invalid}><Text style={styles.title}>Module not found</Text><Pressable onPress={() => router.back()}><Text style={styles.backLink}>Return to dashboard</Text></Pressable></View></SafeAreaView>;
  const canCreate = Boolean(definition.createAction);
  const coverPath = stringify(draft.featured_image).trim() || stringify(draft.banner_image).trim();
  const coverPreviewUri = imageUri(coverPath);
  const socialImagePath = stringify(draft.og_image).trim();
  const socialPreviewUri = imageUri(socialImagePath || coverPath);
  const blogFields = module === 'blogs' && user?.role !== 'super_admin'
    ? definition.fields.filter(field => field.key !== 'ad_content_language' && field.key !== 'article_ads_enabled')
    : definition.fields;
  const isMediaCollection = module === 'gallery' || module === 'newspaper' || module === 'green_gang_stickers';
  const formFields = isMediaCollection ? definition.fields.filter(field => field.key !== 'image') : module === 'blogs' ? blogFields.filter(field => field.key !== 'content') : blogFields;

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <KeyboardAvoidingView style={styles.safe} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <View style={styles.header}>
          <Pressable onPress={() => router.back()} style={styles.back} accessibilityLabel="Back to dashboard"><Text style={styles.backGlyph}>‹</Text></Pressable>
          <View style={styles.headerCopy}><Text style={styles.kicker}>ADMIN MODULE</Text><Text style={styles.title}>{definition.title}</Text></View>
          {canCreate && !editing && !showSettings ? <Pressable onPress={beginCreate} style={styles.add}><Text style={styles.addText}>＋ Add</Text></Pressable> : null}
        </View>
        <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={styles.content} refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => load(true)} tintColor="#176B50" />}>
          <Text style={styles.description}>{definition.description}</Text>
          {module === 'donations' && !editing && !showSettings ? <Pressable onPress={() => setShowSettings(true)} style={styles.settingsButton}><Text style={styles.settingsGlyph}>⚙</Text><View style={{ flex: 1 }}><Text style={styles.settingsTitle}>Donation settings</Text><Text style={styles.settingsCopy}>Bank, UPI and receipt details</Text></View><Text style={styles.chevron}>›</Text></Pressable> : null}
          {module !== 'donations' && module !== 'volunteers' && !editing && !showSettings ? <TextInput value={query} onChangeText={setQuery} placeholder="Search records" placeholderTextColor="#94A099" style={styles.search} returnKeyType="search" /> : null}
          {error ? <View style={styles.errorBox}><Text style={styles.errorText}>{error}</Text><Pressable onPress={() => load()}><Text style={styles.retry}>Retry</Text></Pressable></View> : null}
          {editing ? <View style={styles.formCard}>
            <Text style={styles.formTitle}>{module === 'blogs' ? (draft.id ? 'Edit blog article' : 'Create new blog article') : (draft.id ? 'Edit record' : 'New record')}</Text>
            {module === 'blogs' ? <>
              <View style={styles.imageCard}>
                <Text style={styles.imageTitle}>Featured image / banner *</Text>
                <Text style={styles.imageHelp}>Choose an image from your phone. It is resized and converted to WebP on the server (max 1200 × 630).</Text>
                {coverPreviewUri ? <Image source={{ uri: coverPreviewUri }} style={styles.coverPreview} resizeMode="cover" /> : <View style={styles.coverEmpty}><Text style={styles.coverGlyph}>▧</Text><Text style={styles.coverEmptyText}>No featured image selected</Text></View>}
                <View style={styles.imageActions}><Pressable onPress={selectFeaturedImage} style={styles.pickImage}><Text style={styles.pickImageText}>{coverPath ? 'Choose another image' : 'Choose featured image'}</Text></Pressable>{coverPath ? <Pressable onPress={() => setDraft(current => ({ ...current, featured_image: '', banner_image: '' }))} style={styles.removeImage}><Text style={styles.removeImageText}>Remove</Text></Pressable> : null}</View>
                {uploadingImage ? <View style={styles.uploading}><ActivityIndicator size="small" color="#176B50" /><Text style={styles.uploadingText}>Uploading and optimizing image…</Text></View> : null}
              </View>
              <Pressable onPress={fillBlogSeo} style={styles.autoSeo}><Text style={styles.autoSeoText}>✧  Auto-fill SEO meta fields</Text></Pressable>
              <View style={styles.seoPreview}><Text style={styles.seoPreviewLabel}>SEARCH PREVIEW</Text><Text style={styles.seoPreviewTitle}>{stringify(draft.seo_title).trim() || (stringify(draft.title).trim() ? `${stringify(draft.title)} | Pradeep Sarang` : 'Article title')}</Text><Text style={styles.seoPreviewUrl}>{stringify(draft.canonical_url).trim() || `https://pradeepsarang.in/blog/${stringify(draft.slug).trim() || 'article-slug'}`}</Text><Text style={styles.seoPreviewDescription} numberOfLines={3}>{stringify(draft.meta_description).trim() || stringify(draft.excerpt).trim() || 'Search description preview will appear here as you write.'}</Text></View>
            </> : null}
            {isMediaCollection ? <View style={styles.imageCard}>
              <Text style={styles.imageTitle}>{module === 'green_gang_stickers' ? 'Sticker image files *' : module === 'gallery' ? 'Gallery images *' : 'Newspaper cutting images *'}</Text>
              <Text style={styles.imageHelp}>{draft.id && module === 'green_gang_stickers' ? 'Choose one image to replace the current sticker image, or leave this empty to keep it.' : 'Choose one or more images. They upload to the matching media collection.'}</Text>
              <Pressable onPress={selectModuleImages} style={styles.pickImage}><Text style={styles.pickImageText}>{selectedMedia.length ? 'Choose different images' : draft.id ? 'Replace sticker image' : 'Browse images'}</Text></Pressable>
              {selectedMedia.length ? <View style={styles.selectedMediaRow}>{selectedMedia.map((asset, index) => <View key={`${asset.uri}-${index}`} style={styles.selectedMediaItem}><Image source={{ uri: asset.uri }} style={styles.selectedMediaPreview} resizeMode="cover" /><Text style={styles.selectedMediaName} numberOfLines={1}>{asset.fileName || `Image ${index + 1}`}</Text><Pressable onPress={() => setSelectedMedia(current => current.filter((_, selectedIndex) => selectedIndex !== index))}><Text style={styles.removeSelectedText}>Remove</Text></Pressable></View>)}</View> : null}
            </View> : null}
            {module === 'blogs' ? <View style={styles.fieldWrap}>
              <Text style={styles.label}>Full content *</Text>
              <BlogRichEditor key={String(draft.id ?? 'new')} value={stringify(draft.content)} onChange={html => setDraft(current => withAutoBlogSeo({ ...current, content: html }, categoryItems, current))} />
              <Text style={styles.editorHelp}>Format text, add headings, lists and links. Formatting is saved with the article.</Text>
            </View> : null}
            {formFields.map(field => <View key={field.key} style={styles.fieldWrap}>
              <View style={styles.fieldHeading}><Text style={styles.label}>{field.label}</Text>{module === 'blogs' && field.key === 'en_title' ? <Pressable disabled={translating} onPress={() => translateBlogTitle(true)}><Text style={styles.translateText}>{translating ? 'Translating…' : '✧ Translate'}</Text></Pressable> : null}</View>
              {module === 'blogs' && field.key === 'category_id' ? <View style={styles.choiceRow}>{categoryItems.map((category, index) => { const value = stringify(category.id ?? category.slug ?? category.name); const active = stringify(draft.category_id) === value; return <Pressable key={value || index} onPress={() => updateBlogField('category_id', value)} style={[styles.choice, active && styles.choiceActive]}><Text style={[styles.choiceText, active && styles.choiceTextActive]}>{stringify(category.name)}</Text></Pressable>; })}</View> : module === 'blogs' && field.key === 'og_image' ? <><View style={styles.socialRow}><TextInput value={socialImagePath} onChangeText={value => updateBlogField('og_image', value)} placeholder="Leave blank to use featured image" placeholderTextColor="#94A099" keyboardType="url" autoCapitalize="none" style={[styles.input, styles.socialInput]} /><Pressable onPress={selectSocialImage} style={styles.socialBrowse}><Text style={styles.pickImageText}>Browse</Text></Pressable></View><Image source={{ uri: socialPreviewUri }} style={styles.socialPreview} resizeMode="cover" /><Text style={styles.imageHelp}>Used when this article is shared. Leave blank to use its featured image.</Text></> : field.choices ? <View style={styles.choiceRow}>{field.choices.map(choice => { const selected = stringify(draft[field.key]) === choice; const label = field.key === 'is_doha_book' ? (choice === '1' ? 'Yes · Awadhi doha book' : 'No') : field.key === 'article_ads_enabled' ? (choice === '1' ? 'Allow ads' : 'Ad-free') : choice; return <Pressable key={choice} onPress={() => updateBlogField(field.key, choice)} style={[styles.choice, selected && styles.choiceActive]}><Text style={[styles.choiceText, selected && styles.choiceTextActive]}>{label}</Text></Pressable>; })}</View> : <TextInput value={stringify(draft[field.key])} onChangeText={value => module === 'blogs' ? updateBlogField(field.key, value) : setDraft(current => ({ ...current, [field.key]: value }))} onBlur={module === 'blogs' && field.key === 'title' ? () => translateBlogTitle(false) : undefined} secureTextEntry={field.secure} keyboardType={field.keyboard ?? 'default'} autoCapitalize={field.keyboard === 'email-address' || field.keyboard === 'url' ? 'none' : 'sentences'} multiline={field.multiline} textAlignVertical={field.multiline ? 'top' : 'center'} style={[styles.input, field.multiline && styles.multiline]} />}
            </View>)}
            <View style={styles.formActions}><Pressable onPress={cancelForm} style={styles.cancel}><Text style={styles.cancelText}>Cancel</Text></Pressable><Pressable onPress={save} disabled={saving} style={[styles.save, saving && { opacity: .65 }]}>{saving ? <View style={styles.savingRow}><ActivityIndicator color="#fff" /><Text style={styles.saveText}>{uploadingSocialImage ? 'Uploading social image' : uploadingImage ? 'Uploading featured image' : 'Saving…'}</Text></View> : <Text style={styles.saveText}>{module === 'blogs' ? (draft.id ? 'Update blog post' : 'Save blog post') : 'Save changes'}</Text>}</Pressable></View>
          </View> : null}
          {showSettings ? <View style={styles.formCard}>
            <Text style={styles.formTitle}>Donation settings</Text>
            {donationSettingsFields.map(field => <View key={field.key} style={styles.fieldWrap}><Text style={styles.label}>{field.label}</Text><TextInput value={stringify(settings[field.key])} onChangeText={value => setSettings(current => ({ ...current, [field.key]: value }))} keyboardType={field.keyboard ?? 'default'} multiline={field.multiline} textAlignVertical={field.multiline ? 'top' : 'center'} style={[styles.input, field.multiline && styles.multiline]} /></View>)}
            <View style={styles.formActions}><Pressable onPress={() => setShowSettings(false)} style={styles.cancel}><Text style={styles.cancelText}>Cancel</Text></Pressable><Pressable onPress={saveSettings} disabled={saving} style={styles.save}>{saving ? <ActivityIndicator color="#fff" /> : <Text style={styles.saveText}>Save settings</Text>}</Pressable></View>
          </View> : null}
          {loading && items.length === 0 ? <View style={styles.loading}><ActivityIndicator color="#176B50" /><Text style={styles.loadingText}>Loading {definition.title.toLowerCase()}…</Text></View> : null}
          {!loading && !editing && !showSettings && filtered.length === 0 ? <View style={styles.empty}><Text style={styles.emptyIcon}>⌕</Text><Text style={styles.emptyTitle}>Nothing here yet</Text><Text style={styles.emptyCopy}>{query ? 'Try another search.' : 'Pull down to refresh the list.'}</Text>{canCreate ? <Pressable onPress={beginCreate} style={styles.emptyButton}><Text style={styles.emptyButtonText}>Add the first record</Text></Pressable> : null}</View> : null}
          {!editing && !showSettings && filtered.map((item, index) => {
            const title = stringify(item[definition.titleKey]) || 'Untitled record';
            const subtitle = definition.subtitleKeys.map(key => stringify(item[key])).filter(Boolean).slice(0, 3).join('  ·  ');
            const rowImage = isMediaCollection ? imageUri(stringify(item.image)) : '';
            return <View style={styles.item} key={stringify(item.id) || `${module}-${index}`}>
              <View style={styles.itemTop}>{rowImage ? <Image source={{ uri: rowImage }} style={styles.moduleThumb} resizeMode={module === 'green_gang_stickers' ? 'contain' : 'cover'} /> : <View style={styles.itemMark}><Text style={styles.itemMarkText}>{title.trim().slice(0, 1).toUpperCase()}</Text></View>}<View style={styles.itemCopy}><Text style={styles.itemTitle} numberOfLines={2}>{title}</Text>{subtitle ? <Text style={styles.itemSub} numberOfLines={2}>{subtitle}</Text> : null}</View>{item.status ? <View style={[styles.status, String(item.status).toLowerCase() === 'published' || String(item.status).toLowerCase() === 'verified' || String(item.status).toLowerCase() === 'active' ? styles.statusGood : styles.statusNeutral]}><Text style={styles.statusText}>{stringify(item.status)}</Text></View> : null}</View>
              {module === 'donations' ? <View style={styles.quickActions}>{['pending', 'verified', 'rejected'].map(status => <Pressable key={status} onPress={() => setDonationStatus(item, status)} style={[styles.quickAction, String(item.status) === status && styles.quickActionActive]}><Text style={[styles.quickText, String(item.status) === status && styles.quickTextActive]}>{status}</Text></Pressable>)}</View> : null}
              {module === 'volunteers' ? <View style={styles.quickActions}>{['Pending', 'Active', 'Inactive'].map(status => <Pressable key={status} onPress={() => setVolunteerStatus(item, status)} style={[styles.quickAction, String(item.status) === status && styles.quickActionActive]}><Text style={[styles.quickText, String(item.status) === status && styles.quickTextActive]}>{status}</Text></Pressable>)}</View> : null}
              {module !== 'donations' ? <View style={styles.itemActions}>{module === 'blogs' ? <><Pressable onPress={() => shareBlog(item, 'whatsapp')} style={styles.shareWhatsapp}><Text style={styles.shareText}>WhatsApp</Text></Pressable><Pressable onPress={() => shareBlog(item, 'facebook')} style={styles.shareFacebook}><Text style={styles.shareText}>Facebook</Text></Pressable></> : null}{module === 'green_gang_stickers' && item.image ? <Pressable onPress={() => void Linking.openURL(imageUri(stringify(item.image))).catch(() => setError('Could not preview sticker image.'))} style={styles.actionButton}><Text style={styles.actionText}>View</Text></Pressable> : null}{definition.updateAction ? <Pressable onPress={() => beginEdit(item)} style={styles.actionButton}><Text style={styles.actionText}>Edit</Text></Pressable> : null}{definition.deleteAction ? <Pressable onPress={() => remove(item)} style={[styles.actionButton, styles.deleteAction]}><Text style={styles.deleteText}>Delete</Text></Pressable> : null}</View> : null}
            </View>;
          })}
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#F5F7F5' }, header: { paddingHorizontal: 17, paddingVertical: 11, flexDirection: 'row', alignItems: 'center', gap: 11, borderBottomColor: '#E8ECE9', borderBottomWidth: 1, backgroundColor: '#F9FAF9' }, back: { width: 39, height: 39, borderRadius: 13, alignItems: 'center', justifyContent: 'center', backgroundColor: '#EAF1EC' }, backGlyph: { color: '#176B50', fontSize: 32, lineHeight: 34, marginTop: -3 }, headerCopy: { flex: 1 }, kicker: { color: '#809087', fontSize: 9, fontWeight: '800', letterSpacing: 1.5 }, title: { color: '#183E32', fontWeight: '800', fontSize: 18, marginTop: 2 }, add: { paddingVertical: 10, paddingHorizontal: 13, backgroundColor: '#176B50', borderRadius: 12 }, addText: { color: '#fff', fontWeight: '800', fontSize: 12 }, content: { padding: 17, paddingBottom: 30, maxWidth: 820, width: '100%', alignSelf: 'center' }, description: { color: '#718077', fontSize: 13, lineHeight: 19, marginBottom: 15 }, settingsButton: { backgroundColor: '#EAF4EE', borderRadius: 16, padding: 14, flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 14 }, settingsGlyph: { color: '#176B50', fontSize: 21 }, settingsTitle: { color: '#1D4938', fontSize: 13, fontWeight: '800' }, settingsCopy: { color: '#6E8276', fontSize: 11, marginTop: 3 }, chevron: { color: '#176B50', fontSize: 25 }, search: { height: 46, borderRadius: 13, borderWidth: 1, borderColor: '#DEE6E0', paddingHorizontal: 14, backgroundColor: '#fff', color: '#253C30', marginBottom: 13 },
  item: { backgroundColor: '#fff', borderRadius: 17, borderColor: '#E7ECE8', borderWidth: 1, padding: 14, marginBottom: 10 }, itemTop: { flexDirection: 'row', alignItems: 'center', gap: 10 }, itemMark: { width: 39, height: 39, borderRadius: 13, backgroundColor: '#EAF4EE', alignItems: 'center', justifyContent: 'center' }, itemMarkText: { color: '#176B50', fontWeight: '800', fontSize: 16 }, itemCopy: { flex: 1, minWidth: 0 }, itemTitle: { color: '#203C30', fontWeight: '800', fontSize: 14 }, itemSub: { color: '#7A8980', fontSize: 11, marginTop: 3 }, status: { paddingVertical: 5, paddingHorizontal: 8, borderRadius: 9 }, statusGood: { backgroundColor: '#E9F6ED' }, statusNeutral: { backgroundColor: '#F1F3F1' }, statusText: { color: '#537060', fontSize: 9, fontWeight: '800', textTransform: 'capitalize' }, itemActions: { flexDirection: 'row', justifyContent: 'flex-end', gap: 8, marginTop: 12, paddingTop: 10, borderTopColor: '#EFF2EF', borderTopWidth: 1 }, actionButton: { borderRadius: 10, paddingVertical: 8, paddingHorizontal: 12, backgroundColor: '#EFF5F1' }, actionText: { color: '#176B50', fontSize: 11, fontWeight: '800' }, deleteAction: { backgroundColor: '#FFF1EF' }, deleteText: { color: '#B5473C', fontSize: 11, fontWeight: '800' }, quickActions: { flexDirection: 'row', gap: 7, marginTop: 12 }, quickAction: { flex: 1, alignItems: 'center', paddingVertical: 8, borderRadius: 10, backgroundColor: '#F2F4F2' }, quickActionActive: { backgroundColor: '#DFF1E7' }, quickText: { color: '#77847D', fontSize: 10, textTransform: 'capitalize', fontWeight: '700' }, quickTextActive: { color: '#176B50' },
  formCard: { backgroundColor: '#fff', borderColor: '#E4EAE5', borderWidth: 1, borderRadius: 19, padding: 16, marginBottom: 14 }, formTitle: { color: '#1C4133', fontSize: 18, fontWeight: '800', marginBottom: 14 }, fieldWrap: { marginBottom: 12 }, label: { color: '#405A4B', fontSize: 11, fontWeight: '700', marginBottom: 6 }, input: { minHeight: 45, borderRadius: 11, borderWidth: 1, borderColor: '#DEE6E0', paddingHorizontal: 12, paddingVertical: 10, color: '#243B2F', backgroundColor: '#FBFCFB', fontSize: 13 }, multiline: { minHeight: 92 }, formActions: { flexDirection: 'row', gap: 9, marginTop: 6 }, cancel: { flex: 1, height: 46, borderRadius: 12, borderWidth: 1, borderColor: '#DEE6E0', alignItems: 'center', justifyContent: 'center' }, cancelText: { color: '#53685B', fontWeight: '800', fontSize: 12 }, save: { flex: 1.3, height: 46, borderRadius: 12, backgroundColor: '#176B50', alignItems: 'center', justifyContent: 'center' }, saveText: { color: '#fff', fontWeight: '800', fontSize: 12 },
  loading: { padding: 30, alignItems: 'center', gap: 10 }, loadingText: { color: '#728077', fontSize: 12 }, empty: { backgroundColor: '#fff', borderRadius: 20, borderColor: '#E7ECE8', borderWidth: 1, padding: 23, alignItems: 'center', marginTop: 5 }, emptyIcon: { color: '#6B9A7F', fontSize: 34 }, emptyTitle: { color: '#224234', fontWeight: '800', fontSize: 16, marginTop: 6 }, emptyCopy: { color: '#78867D', fontSize: 12, marginTop: 4 }, emptyButton: { marginTop: 14, borderRadius: 11, backgroundColor: '#176B50', paddingVertical: 10, paddingHorizontal: 14 }, emptyButtonText: { color: '#fff', fontSize: 11, fontWeight: '800' }, errorBox: { padding: 13, borderRadius: 13, backgroundColor: '#FEF3F2', marginBottom: 12 }, errorText: { color: '#9A2F27', fontSize: 12 }, retry: { color: '#176B50', fontWeight: '800', marginTop: 6 }, invalid: { flex: 1, justifyContent: 'center', alignItems: 'center', gap: 12 }, backLink: { color: '#176B50', fontWeight: '800' },
  fieldHeading: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 6 }, translateText: { color: '#176B50', fontSize: 11, fontWeight: '800' }, choiceRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 }, choice: { paddingHorizontal: 12, paddingVertical: 9, borderRadius: 11, borderColor: '#DCE6DF', borderWidth: 1, backgroundColor: '#FBFCFB' }, choiceActive: { borderColor: '#176B50', backgroundColor: '#E8F4EC' }, choiceText: { color: '#5E7165', fontSize: 11, fontWeight: '700' }, choiceTextActive: { color: '#176B50' }, imageCard: { borderWidth: 1, borderColor: '#DFE8E1', borderRadius: 16, padding: 13, marginBottom: 14, backgroundColor: '#FAFCFA' }, imageTitle: { color: '#244536', fontWeight: '800', fontSize: 13 }, imageHelp: { color: '#7A8980', fontSize: 11, lineHeight: 16, marginTop: 4, marginBottom: 11 }, coverPreview: { width: '100%', aspectRatio: 16 / 9, borderRadius: 12, backgroundColor: '#E8EEE9' }, coverEmpty: { height: 150, borderRadius: 12, backgroundColor: '#EFF4F0', alignItems: 'center', justifyContent: 'center' }, coverGlyph: { color: '#75A68A', fontSize: 35 }, coverEmptyText: { color: '#75877B', fontSize: 11, marginTop: 5 }, imageActions: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 10 }, pickImage: { flex: 1, backgroundColor: '#176B50', minHeight: 42, paddingHorizontal: 12, borderRadius: 11, justifyContent: 'center', alignItems: 'center' }, pickImageText: { color: '#fff', fontSize: 11, fontWeight: '800' }, removeImage: { minHeight: 42, paddingHorizontal: 12, borderRadius: 11, backgroundColor: '#FFF1EF', justifyContent: 'center', alignItems: 'center' }, removeImageText: { color: '#B5473C', fontSize: 11, fontWeight: '800' }, socialRow: { flexDirection: 'row', alignItems: 'center', gap: 8 }, socialInput: { flex: 1 }, socialBrowse: { minHeight: 45, paddingHorizontal: 15, borderRadius: 11, backgroundColor: '#176B50', justifyContent: 'center', alignItems: 'center' }, socialPreview: { width: '100%', aspectRatio: 1.91, borderRadius: 11, backgroundColor: '#E8EEE9', marginTop: 9 }, uploading: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 10 }, uploadingText: { color: '#557361', fontSize: 11, fontWeight: '700' }, autoSeo: { padding: 11, borderRadius: 11, borderColor: '#DCE7DF', borderWidth: 1, alignItems: 'center', marginBottom: 10 }, autoSeoText: { color: '#176B50', fontSize: 11, fontWeight: '800' }, seoPreview: { backgroundColor: '#F1F4F2', borderRadius: 12, padding: 12, marginBottom: 15 }, seoPreviewLabel: { fontSize: 9, color: '#87948B', fontWeight: '800', letterSpacing: 1, marginBottom: 5 }, seoPreviewTitle: { color: '#2263A0', fontWeight: '700', fontSize: 13 }, seoPreviewUrl: { color: '#3D8261', fontSize: 10, marginTop: 3 }, seoPreviewDescription: { color: '#6E7B72', fontSize: 11, lineHeight: 16, marginTop: 4 }, savingRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8 },
  editorHelp: { color: '#78877D', fontSize: 10, lineHeight: 15, marginTop: 6 },
  moduleThumb: { width: 48, height: 48, borderRadius: 11, backgroundColor: '#E8EEE9' }, shareWhatsapp: { borderRadius: 10, paddingVertical: 8, paddingHorizontal: 10, backgroundColor: '#E8F6EC' }, shareFacebook: { borderRadius: 10, paddingVertical: 8, paddingHorizontal: 10, backgroundColor: '#EAF1FC' }, shareText: { color: '#265A43', fontSize: 10, fontWeight: '800' }, selectedMediaRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 10, marginTop: 12 }, selectedMediaItem: { width: 92, padding: 6, borderRadius: 10, borderWidth: 1, borderColor: '#E0E8E1', backgroundColor: '#fff' }, selectedMediaPreview: { width: 78, height: 64, borderRadius: 7, backgroundColor: '#E8EEE9' }, selectedMediaName: { color: '#5C7162', fontSize: 9, marginTop: 4 }, removeSelectedText: { color: '#B5473C', fontSize: 9, fontWeight: '800', marginTop: 3 },
});
