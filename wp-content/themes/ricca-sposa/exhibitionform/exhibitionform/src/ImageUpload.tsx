import React, { useState } from 'react';
import { Upload, Modal, Button } from 'antd';
import { PlusOutlined } from '@ant-design/icons';
import { getNonce, getBase64 } from './utils/helpers';
import config from './config/config';

interface ImageUploadProps {
    uniqueId: string;
    images: string[];
    onImageUpload: (uniqueId: string, url: string) => void;
    onImageDelete: (uniqueId: string, url: string) => void;
}

interface FileWithPreview extends File {
    preview?: string;
}

const ImageUpload: React.FC<ImageUploadProps> = ({ uniqueId, images, onImageUpload, onImageDelete }) => {
    const [previewVisible, setPreviewVisible] = useState<boolean>(false);
    const [previewImage, setPreviewImage] = useState<string>('');
    const [fileList, setFileList] = useState<any[]>(images.map(url => ({
        uid: url,
        name: 'Image',
        status: 'done',
        url: url
    })));

    const handleCancel = () => setPreviewVisible(false);

    const handlePreview = async (file: FileWithPreview) => {
        if (!file.url && !file.preview) {
            file.preview = await getBase64(file.originFileObj as Blob);
        }
        setPreviewImage(file.url || file.preview!);
        setPreviewVisible(true);
    };

    const handleChange = ({ fileList: newFileList }: { fileList: any[] }) => {
        setFileList(newFileList);
    };

    const handleUpload = async ({ file, onSuccess, onError }: { file: File; onSuccess: (data: any, file: File) => void; onError: (error: Error) => void }) => {
        const formData = new FormData();
        formData.append('image', file);
        try {
            const response = await fetch(`${config.apiUrl}/dresses/v1/upload-image`, {
                method: 'POST',
                headers: { 'X-WP-Nonce': getNonce() },
                body: formData,
            });
            const data = await response.json();
            if (response.ok) {
                onSuccess(data, file);
                onImageUpload(uniqueId, data.url);
            } else {
                throw new Error(data.message || 'Failed to upload image');
            }
        } catch (error) {
            console.error('Upload failed:', error);
            onError(error);
        }
    };

    return (
        <div>
            <Upload
                listType="picture-card"
                fileList={fileList}
                onPreview={handlePreview}
                onChange={handleChange}
                customRequest={handleUpload}
            >
                {fileList.length >= 8 ? null : <div><PlusOutlined/><div style={{ marginTop: 8 }}>Upload</div></div>}
            </Upload>
            <Modal visible={previewVisible} footer={null} onCancel={handleCancel}>
                <img alt="preview" style={{ width: '100%' }} src={previewImage} />
            </Modal>
        </div>
    );
};

export default ImageUpload;
