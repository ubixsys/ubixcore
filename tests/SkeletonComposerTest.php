<?php

declare(strict_types=1);

namespace Ubix\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Ubix\Service\JsonService;

/**
 * PHPUnit test case for the skeleton's framework requirement
 *
 * The tag pipeline publishes skeleton/ as it stands, so `composer create-project
 * ubixsys/ubixcore-skeleton` installs whatever its `ubixsys/ubixcore` constraint allows.
 * That constraint once stayed at `^0.2` until 0.47, and every new project got 0.2.1.
 * This keeps it allowing the newest release in CHANGELOG.md, so a release MR that adds
 * a new `## x.y.z` heading must move the skeleton with it.
 */
#[CoversNothing]
final class SkeletonComposerTest extends TestCase
{
    /**
     * The skeleton's caret constraint on the framework allows the newest released version
     *
     * @return void
     */
    public function testSkeletonRequiresTheNewestRelease(): void
    {
        $root     = dirname(__DIR__);
        $composer = (new JsonService(new NullLogger()))->decode((string) file_get_contents($root . '/skeleton/composer.json'));
        $require  = $composer['require'] ?? null;
        $this->assertIsArray($require, 'skeleton/composer.json has no require section');
        $constraint = $require['ubixsys/ubixcore'] ?? null;
        $this->assertIsString($constraint, 'skeleton/composer.json must require ubixsys/ubixcore');

        $found = preg_match('/^## (\d+)\.(\d+)\.(\d+)\b/m', (string) file_get_contents($root . '/CHANGELOG.md'), $released);
        $this->assertSame(1, $found, 'CHANGELOG.md has no released "## x.y.z" heading');
        $this->assertSame(1, preg_match('/^\^(\d+)\.(\d+)(?:\.(\d+))?$/', $constraint, $caret), 'Expected a caret constraint like ^0.47, got ' . $constraint);

        $major     = (int) $released[1];
        $minor     = (int) $released[2];
        $patch     = (int) $released[3];
        $wantMajor = (int) $caret[1];
        $wantMinor = (int) $caret[2];
        $wantPatch = (int) ($caret[3] ?? 0);

        //
        //  Composer's caret: below 1.0 the minor version is the breaking one, so ^0.47 is >=0.47.0 <0.48.0
        //
        $allowedBelowOne = $major === 0 && $minor === $wantMinor && $patch >= $wantPatch;
        $allowedFromOne  = $major === $wantMajor && [$minor, $patch] >= [$wantMinor, $wantPatch];
        $allowed         = $wantMajor === 0 ? $allowedBelowOne : $allowedFromOne;

        $newest  = $major . '.' . $minor . '.' . $patch;
        $message = 'skeleton/composer.json requires ubixsys/ubixcore ' . $constraint . ', which does not allow the newest release ' . $newest;
        $this->assertTrue($allowed, $message . ': new projects would install an old framework. Set it to ^' . $major . '.' . $minor . '.');
    }
}
