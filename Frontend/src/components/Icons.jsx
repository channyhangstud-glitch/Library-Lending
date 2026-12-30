const Icon = ({ children }) => (
  <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">{children}</svg>
)
export const EditIcon = () => <Icon><path d="M4 20l1-5L16 4l4 4L9 19z" /><path d="M13 7l4 4" /></Icon>
export const DeleteIcon = () => <Icon><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5" /></Icon>
export const CloseIcon = () => <Icon><path d="M5 5l14 14M19 5L5 19" /></Icon>
