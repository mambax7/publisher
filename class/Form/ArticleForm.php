<?php
/**
 * Complete Implementation Example: Publisher Module Integration
 * Shows how to integrate the new editor architecture into a real XOOPS module
 */

namespace XoopsModules\Publisher\Form;

use Xmf\Editor\EditorFactory;
use Xmf\Editor\Contract\EditorModuleProviderInterface;
use XoopsModules\Publisher\ModuleEditorProvider;

class ArticleForm
{
	private $editorFactory;
	private readonly EditorModuleProviderInterface $moduleProvider;
	private $helper;

	public function __construct()
	{
		global $xoopsContainer;

		$this->helper = \XoopsModules\Publisher\Helper::getInstance();
		$this->moduleProvider = new ModuleEditorProvider();
		$this->editorFactory = new EditorFactory($xoopsContainer, $this->moduleProvider);
	}

	public function createForm($article = null)
	{
		include dirname(__DIR__, 4) . '/mainfile.php';
		// Add backslash prefix for global XOOPS classes
//		$form = new \XoopsThemeForm(_MD_PUBLISHER_ARTICLE_FORM, 'article_form', 'article.php', 'post', true);
		$form = new \XoopsThemeForm(_MD_PUBLISHER_ARTICLE_FORM, 'article_form', 'article.php', 'post');

		// Title field - also add backslash
		$form->addElement(new \XoopsFormText(_MD_PUBLISHER_TITLE, 'title', 50, 255, $article ? $article->getVar('title') : ''), true);

		// Summary editor
		$summaryEditor = $this->createEditor(
			'summary',
			_MD_PUBLISHER_SUMMARY,
			$article ? $article->getVar('summary', 'e') : '',
			false
		);
		$form->addElement($summaryEditor);

		// Article body editor
		$bodyEditor = $this->createEditor(
			'article_body',
			_MD_PUBLISHER_BODY,
			$article ? $article->getVar('body', 'e') : '',
			true
		);
		$form->addElement($bodyEditor);

		// Submit buttons - add backslashes here too
		$buttonTray = new \XoopsFormElementTray('', '');
		$buttonTray->addElement(new \XoopsFormButton('', 'submit', _SUBMIT, 'submit'));
		$buttonTray->addElement(new \XoopsFormButton('', 'preview', _PREVIEW, 'submit'));
		$form->addElement($buttonTray);

		return $form;
	}

	private function createEditor($context, $caption, $value, $required = false)
	{
		// Use the modern editor factory
		$editor = $this->editorFactory->create($context, [
			'name' => $context,
			'value' => $value
		]);

		// For backward compatibility, wrap in XoopsFormLabel - add backslash
		$editorHtml = $editor->render($value, ['name' => $context]);

		// Create form element - add backslash
		$formElement = new \XoopsFormLabel($caption, $editorHtml, $context);
		if ($required) {
			$formElement->setRequired();
		}

		return $formElement;
	}

	public function processSubmit($data)
	{
		// Process the submitted data
		$article = $this->helper->getHandler('Item')->create();

		// Set basic fields
		$article->setVar('title', $data['title']);

		// Process editor content
		$summaryEditor = $this->editorFactory->create('summary');
		$bodyEditor = $this->editorFactory->create('article_body');

		$article->setVar('summary', $summaryEditor->getContent($data['summary']));
		$article->setVar('body', $bodyEditor->getContent($data['article_body']));

		return $article;
	}
}
