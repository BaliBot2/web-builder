import(common.tpl)

[data-v-homepage-url]|href = $this->editorOnly['homepage_url']
[data-v-live-site-url]|href = $this->editorOnly['live_site_url']
[data-v-media-url]|href = $this->editorOnly['media_url']
[data-v-settings-url]|href = $this->editorOnly['settings_url']
[data-v-pages-url]|href = $this->editorOnly['pages_url']
[data-v-profile-url]|href = $this->editorOnly['profile_url']
[data-v-active-site]|innerText = $this->editorOnly['active_site']
[data-v-active-theme]|innerText = $this->editorOnly['theme']
[data-v-last-backup]|innerText = $this->editorOnly['last_backup'] ?: 'No backups yet'

[data-v-editor-pages] [data-v-editor-page]|deleteAllButFirstChild
[data-v-editor-pages] [data-v-editor-page]|before = <?php
foreach (($this->editorOnly['pages'] ?? []) as $page) {
?>
[data-v-editor-pages] [data-v-editor-page] [data-v-page-title] = $page['title']
[data-v-editor-pages] [data-v-editor-page] [data-v-page-path] = $page['path']
[data-v-editor-pages] [data-v-editor-page] [data-v-page-status] = ucfirst($page['status'])
[data-v-editor-pages] [data-v-editor-page] [data-v-page-template] = $page['template']
[data-v-editor-pages] [data-v-editor-page] [data-v-page-design-url]|href = $page['design_url']
[data-v-editor-pages] [data-v-editor-page] [data-v-page-edit-url]|href = $page['edit_url']
[data-v-editor-pages] [data-v-editor-page] [data-v-page-view-url]|href = $page['view_url']
[data-v-editor-pages] [data-v-editor-page]|after = <?php
}
?>
