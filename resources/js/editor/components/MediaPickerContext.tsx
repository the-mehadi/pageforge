import { createContext, useContext } from 'react';

export type PickedMedia = { url: string; alt: string | null } | null;

export type MediaPickerApi = {
    pick: () => Promise<PickedMedia>;
};

export const MediaPickerContext = createContext<MediaPickerApi>({
    pick: async () => null,
});

export function useMediaPicker(): MediaPickerApi {
    return useContext(MediaPickerContext);
}
