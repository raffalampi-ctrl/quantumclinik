import { Eraser } from 'lucide-react';
import type { PointerEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';

type SignaturePadProps = {
    onChange: (dataUrl: string) => void;
    height?: number;
};

export function SignaturePad({ onChange, height = 160 }: SignaturePadProps) {
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const [drawing, setDrawing] = useState(false);
    const [hasInk, setHasInk] = useState(false);

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) {
            return;
        }
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.strokeStyle = '#0f172a';
        ctx.lineWidth = 2.4;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
    }, []);

    const getCoords = (event: PointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current;
        if (!canvas) {
            return { x: 0, y: 0 };
        }
        const rect = canvas.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;
        return {
            x: (event.clientX - rect.left) * scaleX,
            y: (event.clientY - rect.top) * scaleY,
        };
    };

    const handlePointerDown = (event: PointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx) {
            return;
        }
        canvas.setPointerCapture(event.pointerId);
        const { x, y } = getCoords(event);
        ctx.beginPath();
        ctx.moveTo(x, y);
        setDrawing(true);
    };

    const handlePointerMove = (event: PointerEvent<HTMLCanvasElement>) => {
        if (!drawing) {
            return;
        }
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx) {
            return;
        }
        const { x, y } = getCoords(event);
        ctx.lineTo(x, y);
        ctx.stroke();
        setHasInk(true);
    };

    const handlePointerUp = () => {
        if (!drawing) {
            return;
        }
        setDrawing(false);
        const canvas = canvasRef.current;
        if (canvas && hasInk) {
            onChange(canvas.toDataURL('image/png'));
        }
    };

    const clearCanvas = () => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx) {
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        setHasInk(false);
        onChange('');
    };

    return (
        <div className="space-y-2">
            <div className="relative overflow-hidden rounded-2xl border-2 border-dashed border-primary/40 bg-white">
                <canvas
                    ref={canvasRef}
                    width={640}
                    height={height * 2}
                    style={{ height: `${height}px` }}
                    onPointerDown={handlePointerDown}
                    onPointerMove={handlePointerMove}
                    onPointerUp={handlePointerUp}
                    onPointerCancel={handlePointerUp}
                    className="w-full cursor-crosshair touch-none"
                />
                {!hasInk && (
                    <span className="pointer-events-none absolute inset-0 flex items-center justify-center text-xs font-medium text-slate-400">
                        Firma qui con il dito su tablet/smartphone o con il
                        mouse
                    </span>
                )}
            </div>
            <div className="flex items-center justify-between text-[11px] text-muted-foreground">
                <span>Firma grafometrica salvata con impronta SHA-256</span>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    onClick={clearCanvas}
                    className="h-7 gap-1 px-2.5 text-xs"
                >
                    <Eraser className="size-3.5" />
                    Cancella
                </Button>
            </div>
        </div>
    );
}
