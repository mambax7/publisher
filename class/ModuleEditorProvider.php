<?php

namespace XoopsModules\Publisher;

use Xmf\Editor\Contract\EditorModuleProviderInterface;

class ModuleEditorProvider implements EditorModuleProviderInterface
{
	public function getPreferredEditor(string $context = 'default'): string
	{
		$helper = Helper::getInstance();

		return match ($context) {
      'article_body' => $helper->getConfig('article_editor', 'tinymce7'),
      'summary' => $helper->getConfig('summary_editor', 'tinymce7'),
      'comment' => 'textarea',
      default => $helper->getConfig('default_editor', 'tinymce7'),
  };
	}

	public function getEditorConfig(string $editorName, string $context = 'default'): array
	{
		$helper = Helper::getInstance();
		$config = [];

		if ($editorName === 'tinymce7') {
			$config = match ($context) {
       'article_body' => [
  						'height' => '500px',
  						'plugins' => 'advlist anchor autolink charmap code codesample directionality emoticons fullscreen help hr image imagetools insertdatetime link lists media nonbreaking pagebreak preview print save searchreplace table template textpattern toc visualblocks visualchars wordcount',
  						'toolbar' => 'undo redo | formatselect | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | image media link | code preview fullscreen',
  						'toolbar_mode' => 'sliding',
  						'image_advtab' => true,
  						'image_caption' => true,
  						'media_live_embeds' => true,
  						'content_style' => 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; font-size: 14px }'
  					],
       'summary' => [
  						'height' => '200px',
  						'plugins' => 'autolink lists link charmap preview searchreplace code',
  						'toolbar' => 'undo redo | bold italic | bullist numlist | link | removeformat | code',
  						'menubar' => false,
  						'statusbar' => false
  					],
       default => [
  						'height' => '300px'
  					],
   };
		}

		return $config;
	}
}
