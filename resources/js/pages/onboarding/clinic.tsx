import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function ClinicOnboarding() {
    const { data, setData, post, processing, errors } = useForm({
        organization_name: '',
        clinic_name: '',
        city: '',
        phone_landline: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/onboarding/clinic');
    };

    return (
        <>
            <Head title="Configura il tuo Studio" />
            <form onSubmit={submit} className="flex flex-col gap-5">
                <div className="grid gap-2">
                    <Label htmlFor="organization_name">
                        Nome Studio / Gruppo Odontoiatrico
                    </Label>
                    <Input
                        id="organization_name"
                        value={data.organization_name}
                        onChange={(e) =>
                            setData('organization_name', e.target.value)
                        }
                        placeholder="Es. Gruppo Odontoiatrico Sorriso"
                        required
                    />
                    <InputError message={errors.organization_name} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="clinic_name">Nome Prima Sede</Label>
                    <Input
                        id="clinic_name"
                        value={data.clinic_name}
                        onChange={(e) => setData('clinic_name', e.target.value)}
                        placeholder="Es. Studio Milano Centro"
                        required
                    />
                    <InputError message={errors.clinic_name} />
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="city">Città</Label>
                        <Input
                            id="city"
                            value={data.city}
                            onChange={(e) => setData('city', e.target.value)}
                            placeholder="Milano"
                        />
                        <InputError message={errors.city} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="phone_landline">
                            Telefono Fisso Studio
                        </Label>
                        <Input
                            id="phone_landline"
                            value={data.phone_landline}
                            onChange={(e) =>
                                setData('phone_landline', e.target.value)
                            }
                            placeholder="+39 02 1234567"
                        />
                        <InputError message={errors.phone_landline} />
                    </div>
                </div>

                <Button type="submit" disabled={processing} className="w-full">
                    Crea sede e accedi a QuantumClinik
                </Button>
            </form>
        </>
    );
}

ClinicOnboarding.layout = {
    title: 'Configura la tua prima sede',
    description:
        'Inserisci i dati dello studio per attivare il workspace multi-tenant QuantumClinik.',
};
