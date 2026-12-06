import { forwardRef, useState } from 'react';
import TextInput from '@/Components/TextInput';
import { Eye, EyeOff } from 'lucide-react';

export default forwardRef(function PasswordInput(
    { className = '', wrapperClassName = '', ...props },
    ref,
) {
    const [visible, setVisible] = useState(false);

    return (
        <div className={`relative ${wrapperClassName}`}>
            <TextInput
                {...props}
                ref={ref}
                type={visible ? 'text' : 'password'}
                className={`pr-10 ${className}`}
            />
            <button
                type="button"
                onClick={() => setVisible((prev) => !prev)}
                className="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 focus:outline-none"
                aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                title={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
            >
                {visible ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
            </button>
        </div>
    );
});
