import { FileText, ImagePlus, X } from 'lucide-react';
import { DragEvent, useEffect, useMemo, useRef, useState } from 'react';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';

const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
const ACCEPTED_EXTENSIONS = ['.jpg', '.jpeg', '.png', '.webp', '.pdf'];

type FileDropzoneProps = {
    files: File[];
    onChange: (files: File[]) => void;
    error?: string;
};

function isAccepted(file: File): boolean {
    const name = file.name.toLowerCase();
    return ACCEPTED_TYPES.includes(file.type) || ACCEPTED_EXTENSIONS.some((extension) => name.endsWith(extension));
}

function fileKey(file: File): string {
    return `${file.name}-${file.size}-${file.lastModified}`;
}

export function FileDropzone({ files, onChange, error }: FileDropzoneProps) {
    const t = useT();
    const inputRef = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);
    const previews = useMemo(
        () => files.map((file) => ({ file, url: file.type.startsWith('image/') ? URL.createObjectURL(file) : null })),
        [files],
    );

    useEffect(() => {
        return () => {
            previews.forEach((preview) => {
                if (preview.url) {
                    URL.revokeObjectURL(preview.url);
                }
            });
        };
    }, [previews]);

    const addFiles = (incoming: FileList | File[]) => {
        const next = [...files];
        Array.from(incoming).forEach((file) => {
            if (!isAccepted(file)) {
                return;
            }
            if (!next.some((existing) => fileKey(existing) === fileKey(file))) {
                next.push(file);
            }
        });
        onChange(next);
        if (inputRef.current) {
            inputRef.current.value = '';
        }
    };

    const onDrop = (event: DragEvent<HTMLButtonElement>) => {
        event.preventDefault();
        setDragging(false);
        addFiles(event.dataTransfer.files);
    };

    return (
        <div className="space-y-3">
            <button
                type="button"
                onClick={() => inputRef.current?.click()}
                onDragEnter={(event) => {
                    event.preventDefault();
                    setDragging(true);
                }}
                onDragOver={(event) => {
                    event.preventDefault();
                    setDragging(true);
                }}
                onDragLeave={(event) => {
                    event.preventDefault();
                    setDragging(false);
                }}
                onDrop={onDrop}
                className={cn(
                    'flex min-h-36 w-full flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-6 text-center transition',
                    dragging ? 'border-wine bg-wine/5' : 'border-wine/25 bg-paper',
                )}
            >
                <ImagePlus className="h-8 w-8 text-wine" />
                <p className="font-medium text-ink">{t('expenses.drop_files')}</p>
                <p className="text-sm text-ink/60">{t('expenses.drop_hint')}</p>
            </button>
            <input
                ref={inputRef}
                type="file"
                multiple
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                className="hidden"
                onChange={(event) => addFiles(event.target.files || [])}
            />
            {files.length > 0 && (
                <div className="grid grid-cols-2 gap-3 md:grid-cols-3">
                    {previews.map((preview, index) => (
                        <div key={fileKey(preview.file)} className="relative overflow-hidden rounded-xl border border-wine/10 bg-white">
                            {preview.url ? (
                                <img src={preview.url} alt={preview.file.name} className="h-28 w-full object-cover" />
                            ) : (
                                <div className="flex h-28 flex-col items-center justify-center gap-2 bg-paper px-2 text-center">
                                    <FileText className="h-7 w-7 text-wine" />
                                    <p className="line-clamp-2 text-xs">{preview.file.name}</p>
                                </div>
                            )}
                            <button
                                type="button"
                                className="absolute right-2 top-2 rounded-full bg-white/90 p-1 text-ink shadow"
                                onClick={() => onChange(files.filter((_, fileIndex) => fileIndex !== index))}
                                aria-label={t('expenses.remove_file')}
                            >
                                <X className="h-4 w-4" />
                            </button>
                            {preview.url && <p className="truncate px-2 py-1 text-xs text-ink/70">{preview.file.name}</p>}
                        </div>
                    ))}
                </div>
            )}
            {error && <p className="text-sm text-red-700">{error}</p>}
        </div>
    );
}
