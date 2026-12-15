<?php

namespace App\Controllers;

use App\Models\ProductModel;
use CodeIgniter\HTTP\ResponseInterface;

class Products extends BaseController
{
    public function index(): ResponseInterface
    {
        $products = model(ProductModel::class)->where('archived_at', null)->orderBy('id', 'ASC')->findAll();

        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setJSON($products);
    }

    public function create(): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }

        $name = trim((string) $this->request->getPost('name'));
        $description = trim((string) $this->request->getPost('description'));
        $price = $this->request->getPost('price');
        if ($name === '' || mb_strlen($name) > 120) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a product name with no more than 120 characters.']);
        }
        if ($description === '' || mb_strlen($description) > 1000) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a product description with no more than 1,000 characters.']);
        }
        if (! is_numeric($price) || ! is_finite((float) $price) || (float) $price <= 0 || (float) $price > 99999999.99) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid price per kilo greater than zero.']);
        }

        $photo = $this->request->getFile('photo');
        if ($photo === null || $photo->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Attach a picture of the rice product.']);
        }
        if (! $photo->isValid() || $photo->hasMoved()) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'The selected image could not be uploaded.']);
        }
        if ($photo->getSize() > 2 * 1024 * 1024) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose an image smaller than 2 MB.']);
        }

        $extensionByMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mimeType = $photo->getMimeType();
        if (! isset($extensionByMime[$mimeType])) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Use a JPG, PNG, or WEBP image.']);
        }

        $uploadDirectory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (! is_dir($uploadDirectory) && ! mkdir($uploadDirectory, 0755, true) && ! is_dir($uploadDirectory)) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not prepare product image storage.']);
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extensionByMime[$mimeType];
        try {
            $photo->move($uploadDirectory, $fileName);
        } catch (\Throwable $error) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save the product image.']);
        }

        $photoPath = 'uploads/products/' . $fileName;
        $products = model(ProductModel::class);
        try {
            $id = $products->insert([
                'name' => $name,
                'category' => 'Rice',
                'description' => $description,
                'price' => round((float) $price, 2),
                'unit' => 'kg',
                'photo' => $photoPath,
            ], true);
            if (! $id) throw new \RuntimeException('Product record was not created.');
        } catch (\Throwable $error) {
            @unlink($uploadDirectory . DIRECTORY_SEPARATOR . $fileName);
            log_message('error', 'Could not add product: {error}', ['error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not add this product. Try again.']);
        }

        return $this->response->setStatusCode(201)->setJSON([
            'message' => 'Product added successfully.',
            'product' => $products->find((int) $id),
        ]);
    }

    public function update(int $id): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }
        $model = model(ProductModel::class);
        $product = $model->find($id);

        if ($product === null) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'Product not found.']);
        }

        $data = $this->request->getPost();
        if (! is_array($data) || $data === []) {
            $data = $this->request->getJSON(true);
        }
        if (! is_array($data)) {
            return $this->response->setStatusCode(400)->setJSON(['message' => 'Invalid product details.']);
        }

        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $price = $data['price'] ?? null;

        if ($name === '' || mb_strlen($name) > 120) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a product name with no more than 120 characters.']);
        }
        if ($description === '' || mb_strlen($description) > 1000) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a product description with no more than 1,000 characters.']);
        }
        if (! is_numeric($price) || (float) $price <= 0) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a price greater than zero.']);
        }
        $changes = [
            'name'  => $name,
            'description' => $description,
            'price' => round((float) $price, 2),
            'unit'  => 'kg',
        ];

        $uploadedFile = $this->request->getFile('photo');
        $newPhotoPath = null;
        if ($uploadedFile !== null && $uploadedFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $uploadedFile->isValid() || $uploadedFile->hasMoved()) {
                return $this->response->setStatusCode(422)->setJSON(['message' => 'The selected image could not be uploaded.']);
            }
            if ($uploadedFile->getSize() > 2 * 1024 * 1024) {
                return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose an image smaller than 2 MB.']);
            }

            $extensionByMime = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            $mimeType = $uploadedFile->getMimeType();
            if (! isset($extensionByMime[$mimeType])) {
                return $this->response->setStatusCode(422)->setJSON(['message' => 'Use a JPG, PNG, or WEBP image.']);
            }

            $uploadDirectory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
            if (! is_dir($uploadDirectory) && ! mkdir($uploadDirectory, 0755, true) && ! is_dir($uploadDirectory)) {
                return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not prepare product image storage.']);
            }

            $fileName = bin2hex(random_bytes(16)) . '.' . $extensionByMime[$mimeType];
            try {
                $uploadedFile->move($uploadDirectory, $fileName);
            } catch (\Throwable $error) {
                return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save the product image.']);
            }

            $newPhotoPath = 'uploads/products/' . $fileName;
            $changes['photo'] = $newPhotoPath;
        }

        if (! $model->update($id, $changes)) {
            if ($newPhotoPath !== null) {
                @unlink(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $newPhotoPath));
            }
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save product changes.']);
        }

        return $this->response->setJSON([
            'message' => 'Product saved successfully.',
            'product' => $model->find($id),
        ]);
    }

    public function adminView(): string|\CodeIgniter\HTTP\ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setBody('Admin sign-in required.');
        }
        return view('admin/products', [
            'products' => model(ProductModel::class)->where('archived_at', null)->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function archive(int $id): ResponseInterface
    {
        if (session()->get('role') !== 'admin') return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        $model = model(ProductModel::class);
        $product = $model->find($id);
        if ($product === null) return $this->response->setStatusCode(404)->setJSON(['message' => 'Product not found.']);
        if (! empty($product['archived_at'])) return $this->response->setStatusCode(409)->setJSON(['message' => 'This product is already archived.']);
        if (! $model->update($id, ['archived_at' => date('Y-m-d H:i:s')])) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not archive this product. Please try again.']);
        }
        return $this->response->setJSON(['message' => 'Product archived. Its picture, description, and pricing are preserved.']);
    }

    public function restore(int $id): ResponseInterface
    {
        if (session()->get('role') !== 'admin') return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        $model = model(ProductModel::class);
        $product = $model->find($id);
        if ($product === null) return $this->response->setStatusCode(404)->setJSON(['message' => 'Product not found.']);
        if (empty($product['archived_at'])) return $this->response->setStatusCode(409)->setJSON(['message' => 'This product is not archived.']);
        if (! $model->update($id, ['archived_at' => null])) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not restore this product. Please try again.']);
        }
        return $this->response->setJSON(['message' => 'Product restored with its original picture, description, and pricing. It is visible on the homepage again.']);
    }

    public function permanentDelete(int $id): ResponseInterface
    {
        if (session()->get('role') !== 'admin') return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);

        $model = model(ProductModel::class);
        $product = $model->find($id);
        if ($product === null) return $this->response->setStatusCode(404)->setJSON(['message' => 'Product not found.']);
        if (empty($product['archived_at'])) return $this->response->setStatusCode(409)->setJSON(['message' => 'Archive this product before permanently deleting it.']);
        if (! $model->delete($id)) return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not permanently delete this product. Please try again.']);

        $this->removeUploadedProductPhoto((string) ($product['photo'] ?? ''));
        return $this->response->setJSON(['message' => 'Product and archived details permanently deleted.']);
    }

    private function removeUploadedProductPhoto(string $photoPath): void
    {
        $prefix = 'uploads/products/';
        $photoPath = str_replace('\\', '/', $photoPath);
        if (! str_starts_with($photoPath, $prefix)) return;

        $uploadRoot = realpath(FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products');
        $filePath = realpath(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $photoPath));
        if ($uploadRoot === false || $filePath === false || ! is_file($filePath)) return;
        if (! str_starts_with($filePath, $uploadRoot . DIRECTORY_SEPARATOR)) return;
        @unlink($filePath);
    }
}
