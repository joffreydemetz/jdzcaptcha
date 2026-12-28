<?php

namespace JDZ\Captcha;

use JDZ\Utils\Data as jData;

/**
 * The state of one puzzle, stored in the session under `<nameSpace>.<id>`: `mode`
 * (`<series>/<theme>`), `icons` (slot from 1 => icon id), `iconIds`, `correctId`,
 * `requested` (image served), `completed` (answered right) and `ts` (when it was built).
 */
class CaptchaData extends jData
{
    public int $id;
    protected int $validForMinutes = 30;

    /**
     * Wraps the stored state of puzzle $id; with no $data, starts a cleared puzzle.
     *
     * @param array<string, mixed> $data the stored session slot
     */
    public function __construct(int $id, array $data = [])
    {
        $this->id = $id;

        if ($data) {
            $this->sets($data);
        } else {
            $this->clear();
        }
    }

    /**
     * Tells whether the puzzle is 30 minutes old or more, from its `ts`.
     */
    public function isExpired(): bool
    {
        $from_time = $this->get('ts');
        $to_time = time();
        $diff_minutes = round(abs($from_time - $to_time) / 60, 2);

        if ($diff_minutes >= $this->validForMinutes) {
            return true;
        }

        return false;
    }

    /**
     * Resets the puzzle: no icons, no answer, not requested, not completed, `ts` set to now.
     * Also drops the attempt keys a 2.2 slot carried.
     *
     * @return $this
     */
    public function clear()
    {
        $this->erase('icons');
        $this->erase('iconIds');
        $this->set('correctId', 0);
        $this->set('requested', false);
        $this->set('completed', false);
        // 2.3.0: the attempt count is the session's (Captcha), not the puzzle's: a 2.2 slot's keys go
        $this->erase('attempts');
        $this->erase('attemptsTimeout');
        $this->set('ts', time());

        return $this;
    }
}
