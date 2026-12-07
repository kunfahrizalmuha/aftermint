<?php
// Name-based theme tags. A token gets the first theme whose keyword appears in its name or symbol.
// This is a transparent heuristic, documented on the methodology page, not a claim about intent.

class Themes
{
    public static function all()
    {
        return array(
            1 => array('name' => 'AI and agents', 'words' => array('ai', 'agent', 'agents', 'gpt', 'llm', 'agi', 'neural', 'bot', 'robot', 'grok', 'claude', 'openai', 'deepseek', 'sentient', 'cyber', 'quantum')),
            2 => array('name' => 'Politics', 'words' => array('trump', 'maga', 'biden', 'kamala', 'vance', 'president', 'putin', 'election', 'vote', 'america', 'usa', 'senate', 'congress', 'melania', 'barron')),
            3 => array('name' => 'Celebrities', 'words' => array('elon', 'musk', 'kanye', 'drake', 'taylor', 'swift', 'mrbeast', 'tate', 'ronaldo', 'messi', 'diddy', 'saylor', 'cz', 'vitalik', 'toly')),
            4 => array('name' => 'Dogs', 'words' => array('dog', 'doge', 'dogs', 'inu', 'shib', 'shiba', 'puppy', 'pup', 'wif', 'corgi', 'pug', 'woof', 'bark')),
            5 => array('name' => 'Cats', 'words' => array('cat', 'cats', 'kitty', 'kitten', 'meow', 'mew', 'neko', 'popcat', 'purr')),
            6 => array('name' => 'Frogs', 'words' => array('pepe', 'frog', 'frogs', 'toad', 'ribbit', 'kek')),
            7 => array('name' => 'Other animals', 'words' => array('monkey', 'ape', 'chimp', 'gorilla', 'bear', 'bull', 'penguin', 'pengu', 'hippo', 'goat', 'fish', 'shark', 'whale', 'duck', 'chicken', 'cow', 'pig', 'horse', 'lion', 'tiger', 'wolf', 'fox', 'panda', 'bird', 'owl', 'snake', 'rabbit', 'bunny', 'hamster', 'rat', 'mouse', 'otter', 'capybara', 'turtle', 'dragon')),
            8 => array('name' => 'Holiday', 'words' => array('christmas', 'xmas', 'santa', 'grinch', 'snow', 'snowman', 'winter', 'elf', 'reindeer', 'holiday', 'gift', 'noel', 'jingle', 'newyear', 'thanksgiving', 'turkey')),
            9 => array('name' => 'Money and markets', 'words' => array('money', 'cash', 'rich', 'million', 'billion', 'dollar', 'usd', 'bank', 'gold', 'stock', 'stocks', 'pump', 'moon', 'lambo', 'profit', 'whale', 'degen', 'bag', 'bags', 'gem', 'alpha', 'sol', 'solana', 'btc', 'bitcoin', 'eth')),
            10 => array('name' => 'Food', 'words' => array('pizza', 'burger', 'banana', 'sushi', 'taco', 'cookie', 'cake', 'coffee', 'tea', 'beer', 'wine', 'bread', 'rice', 'noodle', 'ramen', 'apple', 'cheese', 'donut', 'candy', 'chips')),
            11 => array('name' => 'Games and anime', 'words' => array('game', 'games', 'gaming', 'anime', 'waifu', 'pixel', 'mario', 'pokemon', 'pika', 'goku', 'naruto', 'chad', 'wojak', 'npc', 'boss', 'quest')),
        );
    }

    public static function name($id)
    {
        $all = self::all();
        return isset($all[$id]) ? $all[$id]['name'] : 'Untagged';
    }

    public static function tag($name, $symbol)
    {
        $text = strtolower(trim($name . ' ' . $symbol));
        if ($text === '') {
            return 0;
        }
        // Split camel case and non letters into words, also keep the raw string for compound names.
        $words = preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $set = array_flip($words);
        foreach (self::all() as $id => $t) {
            foreach ($t['words'] as $w) {
                if (isset($set[$w])) {
                    return $id;
                }
                // Longer keywords also match inside compound tickers such as "AIDOG" or "CATWIF".
                if (strlen($w) >= 4 && strpos($text, $w) !== false) {
                    return $id;
                }
            }
        }
        return 0;
    }
}
