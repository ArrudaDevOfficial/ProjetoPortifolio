import { useEffect, useState } from 'react';
import { addChecklistItem, deleteChecklistItem, getChecklist, updateChecklistItem } from './api.js';

export default function TaskModal({ task, onClose }) {
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [newItem, setNewItem] = useState('');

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

    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50" onClick={onClose}>
            <div className="bg-white rounded-lg p-6 w-full max-w-md" onClick={(e) => e.stopPropagation()}>
                <h2 className="font-display text-lg mb-2">{task.title}</h2>
                <a href={`/tasks/${task.id}/edit`} className="text-xs text-brand-purple">Editar tarefa completa</a>

                {loading ? (
                    <p className="text-sm text-gray-400 mt-4">Carregando checklist…</p>
                ) : (
                    <ul className="mt-4 space-y-1">
                        {items.map((item) => (
                            <li key={item.id} className="flex items-center gap-2 text-sm">
                                <input type="checkbox" checked={item.is_done} onChange={() => handleToggle(item)} />
                                <span className={item.is_done ? 'line-through text-gray-400' : ''}>{item.description}</span>
                                <button onClick={() => handleDelete(item)} className="text-xs text-red-500 ml-auto">remover</button>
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
