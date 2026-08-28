<?php

declare(strict_types=1);

namespace Drupal\nttdata_voting\Application;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\FileRepositoryInterface;

/**
 * Copies versioned demonstration assets into managed public files.
 */
final class DemoOptionImageProvisioner implements DemoOptionImageProvisionerInterface {

  private const DEMO_IMAGE_DIRECTORY = 'public://nttdata-voting-demo';

  /**
   * Whether the public destination has been prepared in this process.
   */
  private bool $destinationPrepared = FALSE;

  /**
   * Constructs the image provisioner.
   */
  public function __construct(
    private readonly FileRepositoryInterface $fileRepository,
    private readonly FileSystemInterface $fileSystem,
    private readonly ModuleExtensionList $moduleExtensionList,
    private readonly string $appRoot,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function prepareDestination(): void {
    if ($this->destinationPrepared) {
      return;
    }

    $options = FileSystemInterface::CREATE_DIRECTORY
      | FileSystemInterface::MODIFY_PERMISSIONS;
    $directory = self::DEMO_IMAGE_DIRECTORY;
    if (!$this->fileSystem->prepareDirectory($directory, $options)) {
      throw new \RuntimeException(
        'Unable to prepare the public demonstration image directory.',
      );
    }

    $this->destinationPrepared = TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function provision(string $filename, string $alt): array {
    $this->assertSafeFilename($filename);
    $this->prepareDestination();
    $image = $this->fileRepository->writeData(
      $this->readPackagedImage($filename),
      sprintf('%s/%s', self::DEMO_IMAGE_DIRECTORY, $filename),
      FileExists::Replace,
    );
    $image_id = (int) $image->id();
    if ($image_id <= 0) {
      throw new \LogicException('The image repository returned an invalid file.');
    }

    return [
      'target_id' => $image_id,
      'alt' => $alt,
    ];
  }

  /**
   * Prevents traversal when the service receives an invalid internal asset.
   */
  private function assertSafeFilename(string $filename): void {
    if (preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\z/D', $filename) === 1) {
      return;
    }

    throw new \InvalidArgumentException(
      'The demonstration image filename is invalid.',
    );
  }

  /**
   * Reads a versioned image asset from this module.
   */
  private function readPackagedImage(string $filename): string {
    $module_path = $this->moduleExtensionList->getPath('nttdata_voting');
    $asset_path = sprintf(
      '%s/%s/assets/demo-options/%s',
      $this->appRoot,
      $module_path,
      $filename,
    );
    if (!is_file($asset_path) || !is_readable($asset_path)) {
      throw new \RuntimeException(sprintf(
        'Unable to read the demonstration image %s.',
        $filename,
      ));
    }

    $contents = file_get_contents($asset_path);
    if ($contents !== FALSE) {
      return $contents;
    }

    throw new \RuntimeException(sprintf(
      'Unable to read the demonstration image %s.',
      $filename,
    ));
  }

}
