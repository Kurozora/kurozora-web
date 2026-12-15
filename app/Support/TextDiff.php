<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

final class TextDiff
{
    /**
     * The most word pairs compared before a changed passage is shown as replaced whole.
     *
     * @var int
     */
    private const int MAX_COMPARISONS = 250_000;

    /**
     * The new text with the words the change removed in `del` and the words it added in `ins`.
     *
     * @param string $oldText
     * @param string $newText
     *
     * @return HtmlString
     */
    public static function html(string $oldText, string $newText): HtmlString
    {
        $html = '';
        $removedText = '';
        $addedText = '';

        foreach (self::operations(self::words($oldText), self::words($newText)) as [$isRemoved, $isAdded, $text]) {
            if ($isRemoved) {
                $removedText .= $text;
            } else if ($isAdded) {
                $addedText .= $text;
            } else {
                $html .= self::changeHtml($removedText, $addedText) . e($text);
                $removedText = '';
                $addedText = '';
            }
        }

        return new HtmlString($html . self::changeHtml($removedText, $addedText));
    }

    /**
     * The words of the text, each with the whitespace after it.
     *
     * @param string $text
     *
     * @return array
     */
    private static function words(string $text): array
    {
        preg_match_all('/([\p{Han}\p{Hiragana}\p{Katakana}]|[^\s\p{Han}\p{Hiragana}\p{Katakana}]+)(\s*)/u', $text, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match) => [$match[1], $match[2]], $matches);
    }

    /**
     * The steps from the old words to the new ones.
     *
     * @param array $oldWords
     * @param array $newWords
     *
     * @return array
     */
    private static function operations(array $oldWords, array $newWords): array
    {
        $oldCount = count($oldWords);
        $newCount = count($newWords);
        $prefixCount = 0;
        $suffixCount = 0;

        while ($prefixCount < $oldCount && $prefixCount < $newCount && $oldWords[$prefixCount][0] === $newWords[$prefixCount][0]) {
            $prefixCount++;
        }

        while ($suffixCount < $oldCount - $prefixCount && $suffixCount < $newCount - $prefixCount && $oldWords[$oldCount - $suffixCount - 1][0] === $newWords[$newCount - $suffixCount - 1][0]) {
            $suffixCount++;
        }

        $operations = [];

        for ($index = 0; $index < $prefixCount; $index++) {
            $operations[] = self::keptOperation($oldWords[$index], $newWords[$index]);
        }

        $middleOperations = self::middleOperations(
            array_slice($oldWords, $prefixCount, $oldCount - $prefixCount - $suffixCount),
            array_slice($newWords, $prefixCount, $newCount - $prefixCount - $suffixCount)
        );

        foreach ($middleOperations as $operation) {
            $operations[] = $operation;
        }

        for ($index = $suffixCount; $index > 0; $index--) {
            $operations[] = self::keptOperation($oldWords[$oldCount - $index], $newWords[$newCount - $index]);
        }

        return $operations;
    }

    /**
     * The steps between the first and last changed words.
     *
     * @param array $oldWords
     * @param array $newWords
     *
     * @return array
     */
    private static function middleOperations(array $oldWords, array $newWords): array
    {
        $oldCount = count($oldWords);
        $newCount = count($newWords);

        if ($oldCount * $newCount > self::MAX_COMPARISONS) {
            return [
                ...array_map(fn (array $word) => [true, false, $word[0] . $word[1]], $oldWords),
                ...array_map(fn (array $word) => [false, true, $word[0] . $word[1]], $newWords),
            ];
        }

        $commonLengths = array_fill(0, $oldCount + 1, array_fill(0, $newCount + 1, 0));

        for ($oldIndex = $oldCount - 1; $oldIndex >= 0; $oldIndex--) {
            for ($newIndex = $newCount - 1; $newIndex >= 0; $newIndex--) {
                $commonLengths[$oldIndex][$newIndex] = $oldWords[$oldIndex][0] === $newWords[$newIndex][0]
                    ? $commonLengths[$oldIndex + 1][$newIndex + 1] + 1
                    : max($commonLengths[$oldIndex + 1][$newIndex], $commonLengths[$oldIndex][$newIndex + 1]);
            }
        }

        $operations = [];
        $oldIndex = 0;
        $newIndex = 0;

        while ($oldIndex < $oldCount || $newIndex < $newCount) {
            if ($oldIndex < $oldCount && $newIndex < $newCount && $oldWords[$oldIndex][0] === $newWords[$newIndex][0]) {
                $operations[] = self::keptOperation($oldWords[$oldIndex], $newWords[$newIndex]);
                $oldIndex++;
                $newIndex++;
            } else if ($newIndex >= $newCount || ($oldIndex < $oldCount && $commonLengths[$oldIndex + 1][$newIndex] >= $commonLengths[$oldIndex][$newIndex + 1])) {
                $operations[] = [true, false, $oldWords[$oldIndex][0] . $oldWords[$oldIndex][1]];
                $oldIndex++;
            } else {
                $operations[] = [false, true, $newWords[$newIndex][0] . $newWords[$newIndex][1]];
                $newIndex++;
            }
        }

        return $operations;
    }

    /**
     * The step keeping a word, with the whitespace the new text has after it.
     *
     * @param array $oldWord
     * @param array $newWord
     *
     * @return array
     */
    private static function keptOperation(array $oldWord, array $newWord): array
    {
        return [false, false, $newWord[0] . ($newWord[1] === '' ? $oldWord[1] : $newWord[1])];
    }

    /**
     * The markup for the words removed and added between two kept words.
     *
     * @param string $removedText
     * @param string $addedText
     *
     * @return string
     */
    private static function changeHtml(string $removedText, string $addedText): string
    {
        $trimmedRemovedText = rtrim($removedText);
        $trimmedAddedText = rtrim($addedText);
        $html = '';

        if ($trimmedRemovedText !== '') {
            $html .= '<del>' . e($trimmedRemovedText) . '</del>';
        }

        if ($trimmedRemovedText !== '' && $trimmedAddedText !== '') {
            $html .= ' ';
        }

        if ($trimmedAddedText !== '') {
            $html .= '<ins>' . e($trimmedAddedText) . '</ins>';
        }

        $trailingWhitespace = $addedText !== ''
            ? substr($addedText, strlen($trimmedAddedText))
            : substr($removedText, strlen($trimmedRemovedText));

        return $html . e($trailingWhitespace);
    }
}
