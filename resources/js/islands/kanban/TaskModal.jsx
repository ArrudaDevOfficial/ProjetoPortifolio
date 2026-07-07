import { useEffect, useState } from 'react';
import { addChecklistItem, deleteChecklistItem, getChecklist, updateChecklistItem, updateTaskDetails } from './api.js';

export default function TaskModal({ task, isStandalone, onClose }) {
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [newItem, setNewItem] = useState('');
    const [description, setDescription] = useState(task.description ?? '');
    const [savingDescription, setSavingDescription] = useState(false);
    const [driveLink, setDriveLink] = useState(task.drive_link ?? '');
    const [savingLink, setSavingLink] = useState(false);

    useEffect(() => {
        getChecklist(task.id).then((response) => {
            setItems(response.data.data.items);
            setLoading(false);
        });
    }, [task.id]);

    async function handleAdd(e) {
        e.preventDefault();
        if (!newItem.trim()) return;
        const response = await addChecklistItem(task.id, newItem);
        setItems((prev) => [...prev, response.data.data.item]);
        setNewItem('');
    }

    async function handleToggle(item) {
        const response = await updateChecklistItem(item.id, { is_done: !item.is_done });
        setItems((prev) => prev.map((i) => (i.id === item.id ? response.data.data.item : i)));
    }

    async function handleDelete(item) {
        await deleteChecklistItem(item.id);
        setItems((prev) => prev.filter((i) => i.id !== item.id));
    }

    async function handleSaveDescription() {
        if (description === (task.description ?? '')) return;
        setSavingDescription(true);
        await updateTaskDetails(task.id, { description });
        setSavingDescription(false);
    }

    async function handleSaveLink() {
        if (driveLink === (task.drive_link ?? '')) return;
        setSavingLink(true);
        await updateTaskDetails(task.id, { drive_link: driveLink || null });
        setSavingLink(false);
    }

    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 animate-fade-in" onClick={onClose}>
            <div className="bg-white rounded-lg p-6 w-full max-w-md animate-scale-in" onClick={(e) => e.stopPropagation()}>
                <h2 className="font-display text-lg mb-2">{task.title}</h2>
                {!isStandalone && (
                    <a href={`/tasks/${task.id}/edit`} className="text-xs text-brand-purple transition-colors hover:text-brand-magenta">Editar tarefa completa</a>
                )}

                <div className="mt-4">
                    <label className="text-xs text-gray-500 uppercase tracking-wide">Descrição</label>
                    <textarea
                        className="w-full text-sm rounded border-gray-300 mt-1 transition-colors focus:border-brand-purple"
                        rows="3"
                        placeholder="Adicione uma descrição..."
                        value={description}
                        onChange={(e) => setDescription(e.target.value)}
                        onBlur={handleSaveDescription}
                    />
                    {savingDescription && <p className="text-xs text-gray-400 mt-1">Salvando…</p>}
                </div>

                <div className="mt-4">
                    <div className="flex items-center justify-between">
                        <label className="text-xs text-gray-500 uppercase tracking-wide">Link (Drive ou outro armazenamento)</label>
                        {driveLink && (
                            <a href={driveLink} target="_blank" rel="noopener noreferrer" className="text-xs text-brand-purple transition-colors hover:text-brand-magenta">
                                Abrir ↗
                            </a>
                        )}
                    </div>
                    <input
                        type="url"
                        className="w-full text-sm rounded border-gray-300 mt-1 transition-colors focus:border-brand-purple"
                        placeholder="https://drive.google.com/..."
                        value={driveLink}
                        onChange={(e) => setDriveLink(e.target.value)}
                        onBlur={handleSaveLink}
                    />
                    {savingLink && <p className="text-xs text-gray-400 mt-1">Salvando…</p>}
                </div>

                {loading ? (
                    <p className="text-sm text-gray-400 mt-4">Carregando checklist…</p>
                ) : (
                    <ul className="mt-4 space-y-1">
                        {items.map((item) => (
                            <li key={item.id} className="flex items-center gap-2 text-sm animate-fade-in">
                                <input type="checkbox" checked={item.is_done} onChange={() => handleToggle(item)} />
                                <span className={`transition-colors ${item.is_done ? 'line-through text-gray-400' : ''}`}>{item.description}</span>
                                <button onClick={() => handleDelete(item)} className="text-xs text-red-500 ml-auto transition-colors hover:text-red-700">remover</button>
                            </li>
                        ))}
                    </ul>
                )}

                <form onSubmit={handleAdd} className="mt-3 flex gap-2">
                    <input
                        className="flex-1 text-sm rounded border-gray-300"
                        placeholder="Novo item do checklist"
                        value={newItem}
                        onChange={(e) => setNewItem(e.target.value)}
                    />
                    <button type="submit" className="text-xs text-brand-purple font-semibold">Adicionar</button>
                </form>

                <button onClick={onClose} className="mt-4 text-xs text-gray-500">Fechar</button>
            </div>
        </div>
    );
}
