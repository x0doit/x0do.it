<?php
/**
 * Author: github x0doit
 */

$config = array (
  'sname' => 'x0doit.dev',
  'developer_name' => 'x0doit',
  'title' => (tr('Портфолио разработчика & дизайнера | {sname}')),
  'charset' => 'utf-8',
  'descr' => (tr('Персональное портфолио веб-разработчика и UI/UX дизайнера {sname} в стилистике Material Design 3.')),
  'keywords' => (tr('{sname}, портфолио, веб-разработчик, UI/UX дизайнер, Material Design 3, Material You, PHP')),
  'url' => 'http://zeportfolio.local/',
  'theme' => 'x0doit',
  'contacts' => 
  array (
    'email' => 'x0doit@example.com',
    'location' => 'Remote / Global',
  ),
  'socials' => 
  array (
    'github' => 'https://github.com/x0doit',
    'telegram' => '',
    'vk' => '',
    'linkedin' => '',
    'x' => '',
    'instagram' => '',
    'facebook' => '',
    'youtube' => '',
    'tiktok' => '',
    'discord' => '',
    'threads' => '',
    'behance' => '',
    'dribbble' => '',
    'medium' => '',
    'habr' => '',
    'stackoverflow' => '',
    'codepen' => '',
    'gitlab' => '',
    'reddit' => '',
    'pinterest' => '',
    'twitch' => '',
  ),
  'offline' => 'no',
);

$config['_text_patterns'] = [];
foreach (['title', 'descr', 'keywords'] as $config_text_key) {
    $config['_text_patterns'][$config_text_key] = $config[$config_text_key];
    $config[$config_text_key] = str_replace('{sname}', $config['sname'], $config[$config_text_key]);
}
?>
