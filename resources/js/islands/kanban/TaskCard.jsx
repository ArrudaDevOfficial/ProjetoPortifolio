import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';

export default function TaskCard({ task, onOpen }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({
        id: task.id,
        disabled: !task.can_edit,
    });

    const style = {
        transform: CSS.Transform.toString(transform),
        transition,
        opacity: isDragging ? 0.5 : 1,
    };

    return (
        <div
            ref={setNodeRef}
            style={style}
            {...attributes}
            {...listeners}
            onClick={() => onOpen(task)}
            className="bg-white rounded-lg shadow p-3 mb-2 cursor-pointer"
        >
            <p className="font-semibold text-sm text-gray-800">{task.title}</p>
            <p className="text-xs text-gray-500 mt-1">{task.employee.name}</p>
            <p className="text-xs text-gray-400 mt-1">{task.checklist_done}/{task.checklist_total} itens</p>
        </div>
    );
}
