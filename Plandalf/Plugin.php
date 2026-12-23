<?php

namespace TypechoPlugin\Plandalf;

use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Radio;
use Typecho\Widget\Helper\Form\Element\Text;
use Typecho\Plugin\PluginInterface;
use Widget\Options;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}
require_once __DIR__ . '/Markup.php';

/**
 * Plandalf Checkouts and Deadline timers
 *
 * @package Plandalf
 * @author Plandalf
 * @version 1.0.0
 * @link https://plandalf.com
 */
class Plugin implements PluginInterface
{
    public static function activate()
    {
        \Typecho\Plugin::factory('index.php')->begin = __CLASS__ . '::begin';
        // Only posts and pages can hold tags. Never expand comments or other visitor text.
        \Widget\Base\Contents::pluginHandle()->contentEx = __CLASS__ . '::content';
    }

    public static function deactivate()
    {
    }

    public static function personalConfig(Form $form)
    {
    }

    public static function config(Form $form)
    {
        $zh = Options::alloc()->lang === 'zh_CN';
        $host = new Text('host', null, 'admin.plandalf.dev', $zh ? 'Plandalf 主机名' : 'Plandalf host',
            $zh ? '倒计时需要使用您商店的 Plandalf 主机名。' : Markup::HELP);
        $error = $zh ? '请输入以 .plandalf.dev 结尾的主机名。' : 'Enter a hostname ending in .plandalf.dev.';
        $host->addRule('required', $error)->addRule([Markup::class, 'host'], $error);
        $form->addInput($host);
        $form->addInput(new Radio('mode', $zh ? ['live'=>'正式','test'=>'测试'] : Markup::MODES, 'live',
            $zh ? '默认模式' : 'Default mode', $zh ? '在 Plandalf 设置的高级选项中添加测试域名，并连接 Stripe 测试账户。缺少任一项时，即使选择测试也会实际收费。' : Markup::TEST));
        $form->addInput(new Radio('always', $zh ? ['否','是'] : ['No','Yes'], '0',
            $zh ? '在每个页面加载' : 'Load on every page'));
    }

    public static function content($html)
    {
        $settings = Options::alloc()->plugin('Plandalf');
        return Markup::expand((string) $html, (string) $settings->mode, false, Markup::host((string) $settings->host));
    }

    public static function begin()
    {
        $settings = Options::alloc()->plugin('Plandalf');
        // Inspect the final theme output so the script loads only when an element is visible.
        ob_start(static function ($html) use ($settings) {
            if (stripos($html, '</body>') === false) {
                return $html;
            }
            foreach (headers_list() as $header) {
                if (stripos($header, 'Content-Type:') === 0 && stripos($header, 'text/html') === false) {
                    return $html;
                }
            }
            return Markup::script($html, (string) $settings->host, $settings->always === '1');
        });
    }
}
