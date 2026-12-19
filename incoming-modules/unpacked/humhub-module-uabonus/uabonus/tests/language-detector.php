<?php
require_once __DIR__.'/../components/UkrainianLanguageDetector.php';
use humhub\modules\uabonus\components\UkrainianLanguageDetector;
$ua='Сьогодні чудова погода. Дякую, що читаєте українською! Ми пишемо дописи та коментарі.';
$ru='Сегодня хорошая погода. Спасибо, что читаете и пишете комментарии. Что это такое?';
$en='Today is a beautiful day. Thank you for reading and writing comments in our community.';
if (UkrainianLanguageDetector::ratio($ua)<70) { fwrite(STDERR,"Ukrainian sample scored too low\n"); exit(1); }
if (UkrainianLanguageDetector::ratio($ru)>=70 || UkrainianLanguageDetector::ratio($en)>=70) { fwrite(STDERR,"Russian/English false positive\n"); exit(1); }
if (UkrainianLanguageDetector::ratio('😀✨👍')!==0.0) { fwrite(STDERR,"Emoji-only text must score zero\n"); exit(1); }
echo "Language detector checks passed.\n";
