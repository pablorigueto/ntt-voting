<?php

declare(strict_types=1);

namespace Drupal\Tests\nttdata_voting\Unit\Application;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\FileInterface;
use Drupal\file\FileRepositoryInterface;
use Drupal\nttdata_voting\Application\DemoOptionImageProvisioner;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests isolated provisioning of packaged demonstration images.
 */
#[Group('nttdata_voting')]
final class DemoOptionImageProvisionerTest extends UnitTestCase {

  /**
   * Managed file repository.
   */
  private FileRepositoryInterface&MockObject $fileRepository;

  /**
   * Public stream-wrapper filesystem.
   */
  private FileSystemInterface&MockObject $fileSystem;

  /**
   * Module path resolver.
   */
  private ModuleExtensionList&MockObject $moduleExtensionList;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->fileRepository = $this->createMock(FileRepositoryInterface::class);
    $this->fileSystem = $this->createMock(FileSystemInterface::class);
    $this->moduleExtensionList = $this->createMock(ModuleExtensionList::class);
  }

  /**
   * Tests packaged data, replace semantics, alt text, and one-time preparation.
   */
  public function testProvisionsPackagedImage(): void {
    $asset_path = DRUPAL_ROOT
      . '/modules/custom/nttdata_voting/assets/demo-options/drupal-11.png';
    $asset = file_get_contents($asset_path);
    $this->assertNotFalse($asset);
    $file = $this->createMock(FileInterface::class);
    $file->method('id')->willReturn(42);

    $this->fileSystem->expects($this->once())
      ->method('prepareDirectory')
      ->with(
        'public://nttdata-voting-demo',
        FileSystemInterface::CREATE_DIRECTORY
          | FileSystemInterface::MODIFY_PERMISSIONS,
      )
      ->willReturn(TRUE);
    $this->moduleExtensionList->expects($this->exactly(2))
      ->method('getPath')
      ->with('nttdata_voting')
      ->willReturn('modules/custom/nttdata_voting');
    $this->fileRepository->expects($this->exactly(2))
      ->method('writeData')
      ->with(
        $asset,
        'public://nttdata-voting-demo/drupal-11.png',
        FileExists::Replace,
      )
      ->willReturn($file);

    $provisioner = $this->provisioner();
    $this->assertSame(
      ['target_id' => 42, 'alt' => 'First alt'],
      $provisioner->provision('drupal-11.png', 'First alt'),
    );
    $this->assertSame(
      ['target_id' => 42, 'alt' => 'Second alt'],
      $provisioner->provision('drupal-11.png', 'Second alt'),
    );
  }

  /**
   * Tests fail-fast handling of an unavailable public destination.
   */
  public function testRejectsUnwritableDestination(): void {
    $this->fileSystem->expects($this->once())
      ->method('prepareDirectory')
      ->willReturn(FALSE);
    $this->fileRepository->expects($this->never())->method('writeData');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(
      'Unable to prepare the public demonstration image directory.',
    );
    $this->provisioner()->prepareDestination();
  }

  /**
   * Tests explicit handling of a missing packaged asset.
   */
  public function testRejectsMissingPackagedImage(): void {
    $this->fileSystem->method('prepareDirectory')->willReturn(TRUE);
    $this->moduleExtensionList->method('getPath')
      ->willReturn('modules/custom/nttdata_voting');
    $this->fileRepository->expects($this->never())->method('writeData');

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(
      'Unable to read the demonstration image missing.png.',
    );
    $this->provisioner()->provision('missing.png', 'Missing image');
  }

  /**
   * Tests rejection of traversal before any filesystem access.
   */
  public function testRejectsUnsafeFilename(): void {
    $this->fileSystem->expects($this->never())->method('prepareDirectory');
    $this->moduleExtensionList->expects($this->never())->method('getPath');
    $this->fileRepository->expects($this->never())->method('writeData');

    $this->expectException(\InvalidArgumentException::class);
    $this->provisioner()->provision('../settings.php', 'Unsafe image');
  }

  /**
   * Creates the provisioner with the project Drupal root.
   */
  private function provisioner(): DemoOptionImageProvisioner {
    return new DemoOptionImageProvisioner(
      $this->fileRepository,
      $this->fileSystem,
      $this->moduleExtensionList,
      DRUPAL_ROOT,
    );
  }

}
