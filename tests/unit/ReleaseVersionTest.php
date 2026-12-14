<?php

declare(strict_types=1);

use app\scripts\ReleaseVersion;

final class ReleaseVersionTest extends \Codeception\Test\Unit
{
    public function testInitialReleaseKeepsTheNewNumbering(): void
    {
        foreach (['patch', 'minor', 'major'] as $type) {
            $this->assertSame('v1.27.0', ReleaseVersion::next('v1.27.0', $type, false));
        }
    }

    public function testOnlyExplicitMajorChangesTheFirstNumber(): void
    {
        $this->assertSame('v1.27.1', ReleaseVersion::next('v1.27.0', 'patch', true));
        $this->assertSame('v1.28.0', ReleaseVersion::next('v1.27.9', 'minor', true));
        $this->assertSame('v2.0.0', ReleaseVersion::next('v1.27.9', 'major', true));
        $this->assertSame('v2.13.124', ReleaseVersion::next('v2.13.123', 'patch', true));
    }

    public function testLabelsDefaultToPatchAndIgnoreUnrelatedLabels(): void
    {
        $this->assertSame('patch', ReleaseVersion::bumpType([]));
        $this->assertSame('patch', ReleaseVersion::bumpType([['name' => 'bug'], ['name' => '$(touch /tmp/untrusted)']]));
        foreach (['patch', 'minor', 'major'] as $type) {
            $this->assertSame($type, ReleaseVersion::bumpType([['name' => 'release:' . $type]]));
        }
    }

    public function testConflictingLabelsFailRatherThanGuess(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ReleaseVersion::bumpType([['name' => 'release:minor'], ['name' => 'release:major']]);
    }

    public function testUnknownReleaseLabelFails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ReleaseVersion::bumpType([['name' => 'release:latest']]);
    }

    public function testMissingTagOutsideBootstrapFails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ReleaseVersion::next('v2.13.0', 'patch', false);
    }

    public function testInvalidVersionsAndIncrementsAreRejected(): void
    {
        foreach ([['v1.27.0;id', 'patch'], ['v01.2.3', 'patch'], ['v1.2', 'patch'],
            ['v1.2.3-beta', 'patch'], ['v1.2.3', 'latest'], ['v999999999999999999.0.0', 'major']] as [$version, $type]) {
            try {
                ReleaseVersion::next($version, $type, true);
                $this->fail('Invalid release accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
    }
}
