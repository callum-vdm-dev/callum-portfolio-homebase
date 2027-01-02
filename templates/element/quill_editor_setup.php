<?php
/**
 * @var string $editorId – the DOM id of the editor (e.g. 'editor')
 * @var string $fieldName – the name of the hidden input field (e.g. 'text')
 * @var string|null $initialContent – optional HTML to preload into the editor
 */
$editorId = $editorId ?? 'editor';
$fieldName = $fieldName ?? 'text';
$initialContent = $initialContent ?? '';
$toolbarId = $editorId . '-toolbar';
?>
<!-- Toolbar -->
<div id="<?= $toolbarId ?>">
  <span class="ql-formats">
    <select class="ql-font"></select>
    <select class="ql-size"></select>
  </span>
    <span class="ql-formats">
    <button class="ql-bold"></button>
    <button class="ql-italic"></button>
    <button class="ql-underline"></button>
    <button class="ql-strike"></button>
  </span>
    <span class="ql-formats">
    <select class="ql-color"></select>
    <select class="ql-background"></select>
  </span>
    <span class="ql-formats">
    <button class="ql-script" value="sub"></button>
    <button class="ql-script" value="super"></button>
  </span>
    <span class="ql-formats">
    <button class="ql-header" value="1"></button>
    <button class="ql-header" value="2"></button>
    <button class="ql-blockquote"></button>
    <button class="ql-code-block"></button>
  </span>
    <span class="ql-formats">
    <button class="ql-list" value="ordered"></button>
    <button class="ql-list" value="bullet"></button>
    <button class="ql-indent" value="-1"></button>
    <button class="ql-indent" value="+1"></button>
  </span>
    <span class="ql-formats">
    <button class="ql-direction" value="rtl"></button>
    <select class="ql-align"></select>
  </span>
    <span class="ql-formats">
    <button class="ql-link"></button>
    <button class="ql-image"></button>
    <button class="ql-video"></button>
    <button class="ql-formula"></button>
  </span>
    <span class="ql-formats">
    <button class="ql-clean"></button>
  </span>
</div>

<!-- Editor -->
<?php $this->Form->unlockField($fieldName); ?>
<div
    id="<?= h($editorId) ?>"
    style="height: 300px;"
    data-quill-editor="true"
    data-toolbar-id="<?= h($toolbarId) ?>"
    data-field-id="<?= h($fieldName) ?>"
    data-upload-url="<?= h($this->Url->build(['controller' => 'Posts', 'action' => 'uploadImage'])) ?>"
></div>
<input type="hidden" id="<?= h($fieldName) ?>" name="<?= h($fieldName) ?>" value="<?= h($initialContent) ?>" />
<?= $this->Html->script('admin/quill-setup.js', ['block' => true]) ?>
